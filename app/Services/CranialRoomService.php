<?php

namespace App\Services;

use App\Http\Controllers\Admin\QuizQuestionController;
use App\Models\Card;
use App\Models\CranialMatchResult;
use App\Models\CranialRoom;
use App\Models\CranialRoomMember;
use App\Models\CranialRoomReceipt;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CranialRoomService
{
    public const UNO_TURN_MS = 10_000;

    public const UNO_PHASE_MS = 70_000;

    public const ANSWER_DURATION_MS = 40_000;

    public const MATCH_POLICY_SCAN_PACKAGES = 'scan_packages_v1';

    public const SCAN_SESSION_LIMIT = 5;

    public const QUESTIONS_PER_SCAN = 2;

    public const PACKAGE_QUESTION_LIMIT = self::SCAN_SESSION_LIMIT * self::QUESTIONS_PER_SCAN;

    public function __construct(private CranialUnoEngine $uno) {}

    private function time(): int
    {
        return now()->getTimestampMs();
    }

    private function player(string $id, string $name): array
    {
        return ['id' => $id, 'name' => $name, 'ready' => false, 'count_submitted' => false, 'remaining_cards' => -1, 'score' => 0];
    }

    public function create(string $name, int $cards): JsonResponse
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            try {
                return DB::transaction(function () use ($name, $cards): JsonResponse {
                    $player = (string) Str::uuid();
                    $room = CranialRoom::create(['id' => (string) Str::uuid(), 'code' => Str::upper(Str::random(6)),
                        'state' => ['version' => 1, 'phase' => 'lobby', 'round_id' => null, 'phase_ends_at_ms' => 0,
                            'host_player_id' => $player, 'active_player_id' => null, 'total_cards' => $cards,
                            'players' => [$this->player($player, $name)], 'question' => null, 'uno' => null,
                            'notice' => null, 'result_id' => null, 'winner_player_id' => null,
                            'match_index' => 1, 'round_index' => 0, 'used_questions' => [],
                            'match_policy' => null, 'scan_session_limit' => null, 'questions_per_scan' => null, 'question_limit' => null,
                            'scan_sessions_completed' => 0, 'question_in_session' => 0, 'questions_completed' => 0,
                            'session_primary_player_id' => null, 'session_marker_id' => null,
                            'session_questions' => [], 'session_resolved_instances' => [],
                            'match_answer_reviews' => []]]);

                    return $this->admit($room, $player, $name, 0, 201);
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 7) {
                    throw $exception;
                }
            }
        }
        abort(503, 'Belum dapat membuat kode room unik.');
    }

    private function admit(CranialRoom $room, string $player, string $name, int $slot, int $status): JsonResponse
    {
        $token = bin2hex(random_bytes(32));
        CranialRoomMember::create(['id' => $player, 'cranial_room_id' => $room->id, 'name' => $name, 'slot' => $slot, 'token_hash' => hash('sha256', $token)]);

        return response()->json(['data' => ['room_id' => $room->id, 'player_id' => $player, 'access_token' => $token,
            'state' => $this->snapshot($room, $player)]], $status)->header('Cache-Control', 'no-store');
    }

    public function join(string $name, string $code): JsonResponse
    {
        return DB::transaction(function () use ($name, $code): JsonResponse {
            $room = CranialRoom::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            $state = $room->state;
            abort_unless($state['phase'] === 'lobby' && count($state['players']) === 1, 409, 'Room sudah penuh atau tidak lagi menerima pemain.');
            $player = (string) Str::uuid();
            $state['players'][] = $this->player($player, $name);
            $state['version']++;
            $room->update(['state' => $state]);

            return $this->admit($room, $player, $name, 1, 200);
        }, 3);
    }

    private function member(CranialRoom $room, ?string $token): CranialRoomMember
    {
        abort_if($token === null || ! preg_match('/^[a-f0-9]{64}$/', $token), 401, 'Token anggota room diperlukan.');
        $member = CranialRoomMember::query()->where('token_hash', hash('sha256', $token))->first();
        abort_if($member === null, 401, 'Token anggota tidak valid.');
        abort_unless($member->cranial_room_id === $room->id, 403, 'Token bukan anggota room ini.');

        return $member;
    }

    public function state(string $roomId, ?string $token): JsonResponse
    {
        return DB::transaction(function () use ($roomId, $token): JsonResponse {
            $room = CranialRoom::query()->whereKey($roomId)->lockForUpdate()->firstOrFail();
            $member = $this->member($room, $token);
            $state = $room->state;
            if ($this->tick($state, $room)) {
                $room->update(['state' => $state]);
            }

            return $this->reply($room, $member->id);
        }, 3);
    }

    public function review(string $roomId, string $resultId, ?string $token): JsonResponse
    {
        $room = CranialRoom::query()->whereKey($roomId)->firstOrFail();
        $member = $this->member($room, $token);
        $state = $room->state;
        if (($state['phase'] ?? null) !== 'finished' || ($state['result_id'] ?? null) !== $resultId) {
            return response()
                ->json(['message' => 'Ulasan jawaban hanya tersedia setelah pertandingan selesai.'], 409)
                ->header('Cache-Control', 'no-store');
        }
        $result = CranialMatchResult::query()
            ->whereKey($resultId)
            ->where('cranial_room_id', $roomId)
            ->firstOrFail();

        $hasColumn = Schema::hasColumn('cranial_match_results', 'answer_reviews');
        $rawReviews = $hasColumn ? $result->answer_reviews : null;
        if (! is_array($rawReviews)) {
            return response()->json(['data' => [
                'match_result_id' => $result->id,
                'match_index' => (int) $result->match_index,
                'reviews_available' => false,
                'message' => 'Rincian jawaban tidak tersedia.',
                'summary' => null,
                'items' => [],
            ]])->header('Cache-Control', 'no-store');
        }

        $items = [];
        $summary = ['correct' => 0, 'wrong' => 0, 'skipped' => 0, 'timeout' => 0];
        foreach ($rawReviews as $entry) {
            if (! is_array($entry) || ($entry['owner_player_id'] ?? null) !== $member->id) {
                continue;
            }
            $status = (string) ($entry['status'] ?? '');
            if (array_key_exists($status, $summary)) {
                $summary[$status]++;
            }
            $items[] = [
                'question_instance_id' => (string) ($entry['question_instance_id'] ?? ''),
                'session_number' => (int) ($entry['session_number'] ?? 0),
                'question_number' => (int) ($entry['question_number'] ?? 0),
                'marker_id' => (string) ($entry['marker_id'] ?? ''),
                'prompt' => (string) ($entry['prompt'] ?? ''),
                'points' => (int) ($entry['points'] ?? 0),
                'status' => $status,
                'selected_option_id' => $entry['selected_option_id'] ?? null,
                'correct_option_id' => (string) ($entry['correct_option_id'] ?? ''),
                'points_awarded' => (int) ($entry['points_awarded'] ?? 0),
                'options' => array_values(is_array($entry['options'] ?? null) ? $entry['options'] : []),
            ];
        }

        return response()->json(['data' => [
            'match_result_id' => $result->id,
            'match_index' => (int) $result->match_index,
            'reviews_available' => true,
            'message' => null,
            'summary' => $summary,
            'items' => $items,
        ]])->header('Cache-Control', 'no-store');
    }

    public function action(string $roomId, ?string $token, array $action): JsonResponse
    {
        return DB::transaction(function () use ($roomId, $token, $action): JsonResponse {
            $room = CranialRoom::query()->whereKey($roomId)->lockForUpdate()->firstOrFail();
            $member = $this->member($room, $token);
            $fingerprint = $this->actionFingerprint($action);
            $receipt = CranialRoomReceipt::query()->where('cranial_room_member_id', $member->id)->where('action_id', $action['action_id'])->first();
            if ($receipt !== null) {
                return $receipt->fingerprint === $fingerprint
                    ? response()->json($receipt->response)->header('Cache-Control', 'no-store')
                    : response()->json(['message' => 'ID aksi telah dipakai untuk payload berbeda.'], 409)->header('Cache-Control', 'no-store');
            }
            $state = $room->state;
            if ($this->tick($state, $room)) {
                $room->update(['state' => $state]);
            }
            if ($action['expected_version'] != $state['version'] || ($action['round_id'] ?? null) !== $state['round_id']) {
                return response()->json(['message' => 'Versi atau ronde berubah; ambil snapshot terbaru.'], 409)->header('Cache-Control', 'no-store');
            }
            $working = $state;
            $noOp = ($action['type'] ?? null) === 'leave' && in_array($state['phase'], ['finished', 'cancelled'], true);
            if (! $noOp) {
                try {
                    $this->apply($working, $member->id, $action, $room);
                } catch (ValidationException|DomainException $exception) {
                    return response()
                        ->json([
                            'message' => $exception->getMessage(),
                            'errors' => $exception instanceof ValidationException ? $exception->errors() : ['uno' => [$exception->getMessage()]],
                        ], 422)
                        ->header('Cache-Control', 'no-store');
                }
                $working['version']++;
                $room->update(['state' => $working]);
            }
            $body = ['data' => $this->snapshot($room, $member->id)];
            CranialRoomReceipt::create(['cranial_room_id' => $room->id, 'cranial_room_member_id' => $member->id,
                'action_id' => $action['action_id'], 'fingerprint' => $fingerprint, 'response' => $body]);

            return response()->json($body)->header('Cache-Control', 'no-store');
        }, 3);
    }

    /**
     * Build a deterministic SHA-256 fingerprint for validated room action payloads.
     * Optional null keys (and 0 defaults for total_cards/question_limit) normalize identically.
     *
     * @param  array<string, mixed>  $action
     */
    private function actionFingerprint(array $action): string
    {
        $normalized = [];
        foreach ($action as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (in_array($key, ['expected_version', 'total_cards', 'question_limit', 'card_count'], true)) {
                $intValue = (int) $value;
                if (in_array($key, ['total_cards', 'question_limit'], true) && $intValue === 0) {
                    continue;
                }
                $normalized[$key] = $intValue;

                continue;
            }
            $normalized[$key] = $value;
        }
        ksort($normalized);

        return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['type' => $message]);
        }
    }

    private function apply(array &$state, string $player, array $action, CranialRoom $room): void
    {
        $index = array_find_key($state['players'], fn (array $p): bool => $p['id'] === $player);
        $host = $state['host_player_id'] === $player;
        $type = $action['type'];
        if (in_array($type, ['uno_play', 'uno_draw', 'uno_pass'], true)) {
            $this->require(in_array($state['phase'], ['card_play', 'tie_extension'], true), 'Fase UNO sudah selesai.');
            $previousPlayer = $state['uno']['turn_player_id'];
            $this->uno->act($state['uno'], $player, $action);
            $this->counts($state);
            if ($this->completeEmptyUno($state)) {
                return;
            }
            if (array_key_exists('turn_ends_at_ms', $state['uno']) && ($type !== 'uno_draw' || $state['uno']['turn_player_id'] !== $previousPlayer)) {
                $this->resetUnoTurn($state, $this->time());
            }

            return;
        }
        switch ($type) {
            case 'ready':
                $this->require($state['phase'] === 'lobby', 'Siap hanya di lobby.');
                $state['players'][$index]['ready'] = true;
                break;
            case 'start':
                $this->require($host && $state['phase'] === 'lobby' && count($state['players']) === 2 && ! in_array(false, array_column($state['players'], 'ready'), true), 'Hanya host dapat memulai setelah dua pemain siap.');
                $policy = config('cranial_game.match_policy', self::MATCH_POLICY_SCAN_PACKAGES);
                if ($policy === self::MATCH_POLICY_SCAN_PACKAGES) {
                    $sessionLimit = (int) config('cranial_game.scan_session_limit', self::SCAN_SESSION_LIMIT);
                    $perScan = (int) config('cranial_game.questions_per_scan', self::QUESTIONS_PER_SCAN);
                    $derivedLimit = $sessionLimit * $perScan;
                    $this->require($sessionLimit === self::SCAN_SESSION_LIMIT && $perScan === self::QUESTIONS_PER_SCAN && $derivedLimit === self::PACKAGE_QUESTION_LIMIT, 'Konfigurasi kebijakan paket scan tidak valid.');
                    $requestedLimit = $action['question_limit'] ?? null;
                    if ($requestedLimit !== null && (int) $requestedLimit !== 0) {
                        $this->require((int) $requestedLimit === $derivedLimit, 'Aturan pertandingan aktif adalah 5 sesi scan × 2 soal = 10 soal total; override question_limit yang bertentangan ditolak.');
                    }
                    $state['match_policy'] = self::MATCH_POLICY_SCAN_PACKAGES;
                    $state['answer_policy'] = 'least_cards_only';
                    $state['scan_session_limit'] = $sessionLimit;
                    $state['questions_per_scan'] = $perScan;
                    $state['question_limit'] = $derivedLimit;
                    $state['scan_sessions_completed'] = 0;
                    $state['question_in_session'] = 0;
                    $state['questions_completed'] = 0;
                    $state['session_primary_player_id'] = null;
                    $state['session_marker_id'] = null;
                    $state['session_questions'] = [];
                    $state['session_resolved_instances'] = [];
                    $state['match_answer_reviews'] = [];
                } else {
                    $limit = filter_var(($action['question_limit'] ?? 0) ?: config('cranial_game.question_limit'), FILTER_VALIDATE_INT);
                    $this->require(is_int($limit) && $limit >= 1 && $limit <= 100, 'Aturan akhir belum dipilih: tetapkan question_limit secara eksplisit. 6/12 adalah kartu per pemain, bukan jumlah soal.');
                    $state['question_limit'] = $limit;
                }
                $cards = (int) ($action['total_cards'] ?? 0);
                if ($cards !== 0) {
                    $this->require(in_array($cards, [6, 12], true), 'Kartu awal harus 6 atau 12 per pemain.');
                    $state['total_cards'] = $cards;
                }
                $state['match_started_at_ms'] = $this->time();
                $state['match_scanned_materials'] = [];
                $this->startRound($state);
                break;
            case 'scan':
                $this->require($state['phase'] === 'await_scan' && $state['active_player_id'] === $player, 'Hanya penjawab aktif dapat memindai materi.');
                $marker = $action['marker_id'] ?? '';
                if ($this->isScanPackageMatch($state)) {
                    $this->scanPackage($state, $player, $marker);
                } else {
                    $this->question($state, $marker);
                }
                if (isset($state['match_scanned_materials'])) {
                    $state['match_scanned_materials'][] = ['player_id' => $player, 'marker_id' => $marker];
                }
                break;
            case 'answer':
            case 'pass':
                $this->require(in_array($state['phase'], ['answer_primary', 'answer_steal'], true) && $state['active_player_id'] === $player && ($action['question_instance_id'] ?? null) === $state['question']['instance_id'], 'Soal, fase atau penjawab tidak cocok.');
                if (($state['answer_policy'] ?? null) === 'least_cards_only') {
                    $this->require($state['phase'] === 'answer_primary' && ($state['session_primary_player_id'] ?? null) === $player, 'Hanya pemain dengan kartu paling sedikit yang dapat menjawab.');
                }
                $option = $action['option_id'] ?? null;
                $this->require($type === 'pass' || in_array($option, array_column($state['question']['options'], 'id'), true), 'Pilihan jawaban tidak tersedia.');
                if ($type === 'answer' && $option === $state['correct_option']) {
                    $this->require($state['players'][$index]['score'] <= 2147483647 - $state['question']['points'], 'Batas skor terlampaui.');
                    $points = (int) $state['question']['points'];
                    $state['players'][$index]['score'] += $points;
                    $this->resolveQuestion($state, $room, 'Jawaban benar. Poin dihitung server.', $player, 'correct', $option, $points);
                } elseif (($state['answer_policy'] ?? null) === 'least_cards_only') {
                    $status = $type === 'pass' ? 'skipped' : 'wrong';
                    $selectedOption = $type === 'pass' ? null : $option;
                    $this->resolveQuestion($state, $room, 'Soal selesai tanpa poin. Tidak ada lemparan ke lawan.', $player, $status, $selectedOption, 0);
                } elseif ($state['phase'] === 'answer_primary') {
                    $this->steal($state, $this->time());
                } else {
                    $status = $type === 'pass' ? 'skipped' : 'wrong';
                    $selectedOption = $type === 'pass' ? null : $option;
                    $this->resolveQuestion($state, $room, 'Kedua pemain gagal. Tidak ada poin pada soal ini.', $player, $status, $selectedOption, 0);
                }
                break;
            case 'next_round':
                $this->require($this->canContinueRound($state, $player), 'Hanya pemain yang berhak melanjutkan setelah soal selesai.');
                if ($this->isScanPackageMatch($state)) {
                    $this->advancePackage($state, $room);
                } else {
                    $state['round_index']++;
                    if ($state['round_index'] >= $state['question_limit']) {
                        $this->finish($state, $room);
                    } else {
                        $this->startRound($state);
                    }
                }
                break;
            case 'rematch':
                $this->require($host && $state['phase'] === 'finished', 'Main ulang hanya oleh host setelah hasil.');
                $state['match_index']++;
                $state['round_index'] = 0;
                $state['used_questions'] = [];
                $state['phase'] = 'lobby';
                $state['round_id'] = $state['question'] = $state['correct_option'] = $state['uno'] = $state['result_id'] = $state['winner_player_id'] = $state['notice'] = null;
                $state['active_player_id'] = null;
                $state['answer_policy'] = null;
                $state['match_policy'] = $state['scan_session_limit'] = $state['questions_per_scan'] = $state['question_limit'] = null;
                $state['scan_sessions_completed'] = 0;
                $state['question_in_session'] = 0;
                $state['questions_completed'] = 0;
                $state['session_primary_player_id'] = null;
                $state['session_marker_id'] = null;
                $state['session_questions'] = [];
                $state['session_resolved_instances'] = [];
                $state['match_answer_reviews'] = [];
                unset($state['match_started_at_ms'], $state['match_scanned_materials']);
                foreach ($state['players'] as &$entry) {
                    $entry = $this->player($entry['id'], $entry['name']);
                }
                break;
            case 'leave':
                if ($state['phase'] !== 'finished') {
                    $state['phase'] = 'cancelled';
                    $state['phase_ends_at_ms'] = 0;
                    $state['notice'] = 'Anggota keluar; pertandingan dibatalkan tanpa menetapkan forfeit/pemenang.';
                }
                break;
        }
    }

    private function isScanPackageMatch(array $state): bool
    {
        return ($state['match_policy'] ?? null) === self::MATCH_POLICY_SCAN_PACKAGES;
    }

    private function canContinueRound(array $state, string $player): bool
    {
        $owner = ($state['answer_policy'] ?? null) === 'least_cards_only'
            ? ($state['session_primary_player_id'] ?? null)
            : $state['host_player_id'];

        return $state['phase'] === 'round_result' && $owner === $player;
    }

    private function startRound(array &$state): void
    {
        $state['phase'] = 'card_play';
        $state['round_id'] = (string) Str::uuid();
        $state['question'] = $state['correct_option'] = $state['active_player_id'] = $state['notice'] = null;
        $state['phase_ends_at_ms'] = $this->time() + self::UNO_PHASE_MS;
        if ($this->isScanPackageMatch($state)) {
            $state['question_in_session'] = 0;
            $state['session_primary_player_id'] = null;
            $state['session_marker_id'] = null;
            $state['session_questions'] = [];
        }
        $state['uno'] = $this->uno->deal(array_column($state['players'], 'id'), $state['total_cards'], $state['round_id']);
        $this->resetUnoTurn($state, $this->time());
        $this->counts($state);
    }

    private function resetUnoTurn(array &$state, int $at): void
    {
        $state['uno']['turn_ends_at_ms'] = in_array([], $state['uno']['hands'], true) ? 0 : $at + self::UNO_TURN_MS;
    }

    private function counts(array &$state): void
    {
        foreach ($state['players'] as &$entry) {
            $entry['remaining_cards'] = count($state['uno']['hands'][$entry['id']]);
            $entry['count_submitted'] = true;
        }
    }

    private function completeEmptyUno(array &$state): bool
    {
        if (! in_array($state['phase'], ['card_play', 'tie_extension'], true) || ! is_array($state['uno'] ?? null)) {
            return false;
        }
        $emptyPlayers = array_keys(array_filter($state['uno']['hands'], static fn (array $hand): bool => $hand === []));
        if ($emptyPlayers === []) {
            return false;
        }
        $this->counts($state);
        $winner = count($emptyPlayers) === 1 ? $emptyPlayers[0] : null;
        $state['phase'] = $winner === null ? 'rules_pending' : 'await_scan';
        $state['phase_ends_at_ms'] = 0;
        $state['uno']['turn_ends_at_ms'] = 0;
        $state['active_player_id'] = $winner;
        if ($this->isScanPackageMatch($state)) {
            $state['session_primary_player_id'] = $winner;
        }
        $state['notice'] = $winner === null
            ? 'Kedua tangan kosong; perlu keputusan aturan tanpa memilih pemain secara acak.'
            : 'Kartu habis. Fase UNO selesai; pemenang langsung memindai materi untuk membuka kuis.';

        return true;
    }

    /**
     * @return array{card_id: int, question: array<string, mixed>, correct_option: string}|null
     */
    private function buildPlayableCard(Card $card, string $marker, string $expectedName): ?array
    {
        $options = [];
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $text = $card->{'pilihan_'.strtolower($letter)};
            if (is_string($text) && trim($text) !== '') {
                $options[] = ['id' => $letter, 'text' => $text];
            }
        }
        $correct = array_filter($options, fn (array $o): bool => $o['text'] === $card->jawaban_benar);
        if ($card->nama_saraf !== $expectedName || $card->poin < 1 || $card->poin > 1000000 || trim($card->pertanyaan) === '' || mb_strlen($card->pertanyaan) > 6000 || count($options) < 2 || count($correct) !== 1 || count(array_unique(array_column($options, 'text'))) !== count($options)) {
            return null;
        }

        return [
            'card_id' => $card->id,
            'question' => [
                'id' => (string) Str::uuid(),
                'instance_id' => (string) Str::uuid(),
                'marker_id' => $marker,
                'model_id' => 'cranial-brain-local',
                'prompt' => $card->pertanyaan,
                'points' => (int) $card->poin,
                'options' => $options,
            ],
            'correct_option' => array_values($correct)[0]['id'],
        ];
    }

    private function scanPackage(array &$state, string $player, string $marker): void
    {
        $this->require(($state['scan_sessions_completed'] ?? 0) < ($state['scan_session_limit'] ?? self::SCAN_SESSION_LIMIT), 'Seluruh sesi scan sudah selesai.');
        $this->require(($state['question_in_session'] ?? 0) === 0, 'Paket soal sesi ini sudah aktif.');
        $name = QuizQuestionController::CRANIAL_NERVES[$marker] ?? null;
        $this->require($name !== null, 'Kode materi tidak dikenal.');
        $perScan = (int) ($state['questions_per_scan'] ?? self::QUESTIONS_PER_SCAN);
        $selected = [];
        foreach (Card::query()->where('kode_saraf', $marker)->whereNotIn('id', $state['used_questions'])->orderBy('id')->get() as $card) {
            $built = $this->buildPlayableCard($card, $marker, $name);
            if ($built === null) {
                continue;
            }
            $selected[] = $built;
            if (count($selected) === $perScan) {
                break;
            }
        }
        if (count($selected) < $perScan) {
            throw ValidationException::withMessages(['marker_id' => 'Belum tersedia '.$perScan.' soal valid dan belum dipakai untuk kode ini. Pindai materi lain.']);
        }
        foreach ($selected as $entry) {
            $state['used_questions'][] = $entry['card_id'];
        }
        $state['session_questions'] = array_map(
            static fn (array $entry): array => ['question' => $entry['question'], 'correct_option' => $entry['correct_option']],
            $selected,
        );
        $state['session_primary_player_id'] = $player;
        $state['session_marker_id'] = $marker;
        $state['scan_sessions_completed'] = (int) ($state['scan_sessions_completed'] ?? 0) + 1;
        $state['question_in_session'] = 1;
        $state['question'] = $selected[0]['question'];
        $state['correct_option'] = $selected[0]['correct_option'];
        $state['active_player_id'] = $player;
        $state['phase'] = 'answer_primary';
        $state['phase_ends_at_ms'] = $this->time() + self::ANSWER_DURATION_MS;
        $state['notice'] = null;
    }

    private function question(array &$state, string $marker): void
    {
        $name = QuizQuestionController::CRANIAL_NERVES[$marker] ?? null;
        $this->require($name !== null, 'Kode materi tidak dikenal.');
        foreach (Card::query()->where('kode_saraf', $marker)->whereNotIn('id', $state['used_questions'])->orderBy('id')->get() as $card) {
            $built = $this->buildPlayableCard($card, $marker, $name);
            if ($built === null) {
                continue;
            }
            $state['question'] = $built['question'];
            $state['correct_option'] = $built['correct_option'];
            $state['used_questions'][] = $built['card_id'];
            $state['phase'] = 'answer_primary';
            $state['phase_ends_at_ms'] = $this->time() + self::ANSWER_DURATION_MS;

            return;
        }
        throw ValidationException::withMessages(['marker_id' => 'Belum ada soal valid/belum dipakai untuk kode ini. Pindai materi lain.']);
    }

    private function advancePackage(array &$state, CranialRoom $room): void
    {
        $inSession = (int) ($state['question_in_session'] ?? 0);
        $perScan = (int) ($state['questions_per_scan'] ?? self::QUESTIONS_PER_SCAN);
        if ($inSession > 0 && $inSession < $perScan) {
            $nextIndex = $inSession;
            $nextQuestion = $state['session_questions'][$nextIndex] ?? null;
            $primaryId = $state['session_primary_player_id'] ?? null;
            $this->require(is_array($nextQuestion) && is_string($primaryId) && $primaryId !== '', 'Data soal kedua pada paket tidak tersedia.');
            $state['question_in_session'] = $nextIndex + 1;
            $state['question'] = $nextQuestion['question'];
            $state['correct_option'] = $nextQuestion['correct_option'];
            $state['active_player_id'] = $primaryId;
            $state['phase'] = 'answer_primary';
            $state['phase_ends_at_ms'] = $this->time() + self::ANSWER_DURATION_MS;
            $state['notice'] = null;

            return;
        }
        if ((int) ($state['questions_completed'] ?? 0) >= (int) ($state['question_limit'] ?? self::PACKAGE_QUESTION_LIMIT)) {
            $this->finish($state, $room);

            return;
        }
        $state['round_index']++;
        $this->startRound($state);
    }

    private function recordAnswerReview(array &$state, ?string $ownerPlayerId, string $status, ?string $selectedOptionId, int $pointsAwarded): void
    {
        $question = $state['question'] ?? null;
        $correctOption = $state['correct_option'] ?? null;
        if (! is_array($question) || ! is_string($ownerPlayerId) || ! is_string($correctOption) || $correctOption === '') {
            return;
        }
        $instanceId = (string) ($question['instance_id'] ?? '');
        if ($instanceId === '') {
            return;
        }
        $reviews = is_array($state['match_answer_reviews'] ?? null) ? $state['match_answer_reviews'] : [];
        foreach ($reviews as $existing) {
            if (is_array($existing) && ($existing['question_instance_id'] ?? null) === $instanceId) {
                return;
            }
        }
        $reviews[] = [
            'question_instance_id' => $instanceId,
            'session_number' => $this->isScanPackageMatch($state) ? (int) ($state['scan_sessions_completed'] ?? 0) : ((int) ($state['round_index'] ?? 0) + 1),
            'question_number' => $this->isScanPackageMatch($state) ? (int) ($state['question_in_session'] ?? 0) : 1,
            'marker_id' => (string) ($question['marker_id'] ?? ''),
            'prompt' => (string) ($question['prompt'] ?? ''),
            'options' => array_values(is_array($question['options'] ?? null) ? $question['options'] : []),
            'points' => (int) ($question['points'] ?? 0),
            'owner_player_id' => $ownerPlayerId,
            'status' => $status,
            'selected_option_id' => $selectedOptionId,
            'correct_option_id' => $correctOption,
            'points_awarded' => $pointsAwarded,
        ];
        $state['match_answer_reviews'] = $reviews;
    }

    private function resolveQuestion(array &$state, CranialRoom $room, string $notice, ?string $ownerPlayerId = null, string $status = 'skipped', ?string $selectedOptionId = null, int $pointsAwarded = 0, ?int $resolvedAtMs = null): void
    {
        $this->recordAnswerReview($state, $ownerPlayerId, $status, $selectedOptionId, $pointsAwarded);
        if (! $this->isScanPackageMatch($state)) {
            $state['correct_option'] = null;
            $this->roundResult($state, $notice);

            return;
        }
        $instanceId = $state['question']['instance_id'] ?? null;
        $resolved = is_array($state['session_resolved_instances'] ?? null) ? $state['session_resolved_instances'] : [];
        if (is_string($instanceId) && ! in_array($instanceId, $resolved, true)) {
            $resolved[] = $instanceId;
            $state['session_resolved_instances'] = $resolved;
            $state['questions_completed'] = (int) ($state['questions_completed'] ?? 0) + 1;
        }
        $state['correct_option'] = null;
        $completed = (int) ($state['questions_completed'] ?? 0);
        $limit = (int) ($state['question_limit'] ?? self::PACKAGE_QUESTION_LIMIT);
        if ($completed >= $limit) {
            $this->finish($state, $room, $resolvedAtMs);

            return;
        }
        $inSession = (int) ($state['question_in_session'] ?? 0);
        $perScan = (int) ($state['questions_per_scan'] ?? self::QUESTIONS_PER_SCAN);
        $nextHint = $inSession < $perScan
            ? ' Lanjutkan soal berikutnya dari sesi scan ini.'
            : ' Lanjutkan ke sesi UNO berikutnya.';
        $this->roundResult($state, $notice.$nextHint);
    }

    private function steal(array &$state, int $at): void
    {
        $state['active_player_id'] = array_find(array_column($state['players'], 'id'), fn (string $id): bool => $id !== $state['active_player_id']);
        $state['phase'] = 'answer_steal';
        $state['phase_ends_at_ms'] = $at + 60000;
    }

    private function roundResult(array &$state, string $notice): void
    {
        $state['phase'] = 'round_result';
        $state['phase_ends_at_ms'] = 0;
        $state['active_player_id'] = null;
        $state['notice'] = $notice;
    }

    private function tick(array &$state, CranialRoom $room): bool
    {
        if ($this->completeEmptyUno($state)) {
            $state['version']++;

            return true;
        }
        $changed = false;
        while (in_array($state['phase'], ['card_play', 'tie_extension', 'answer_primary', 'answer_steal'], true)) {
            $turnDeadline = in_array($state['phase'], ['card_play', 'tie_extension'], true)
                ? (int) ($state['uno']['turn_ends_at_ms'] ?? 0) : 0;
            if ($turnDeadline > 0 && $turnDeadline <= $this->time() && $turnDeadline < $state['phase_ends_at_ms']) {
                $this->uno->expireTurn($state['uno']);
                $this->resetUnoTurn($state, $turnDeadline);
                $this->counts($state);
                $state['notice'] = 'Waktu giliran habis. Giliran berpindah.';
                $state['version']++;
                $changed = true;

                continue;
            }
            if ($state['phase_ends_at_ms'] > $this->time()) {
                break;
            }
            $expired = $state['phase_ends_at_ms'];
            if (in_array($state['phase'], ['card_play', 'tie_extension'], true)) {
                $this->counts($state);
                [$first, $second] = array_column($state['players'], 'remaining_cards');
                if ($first === $second) {
                    $state['phase'] = $first === 0 ? 'rules_pending' : 'tie_extension';
                    $state['phase_ends_at_ms'] = $first === 0 ? 0 : $expired + 15000;
                } else {
                    $state['phase'] = 'await_scan';
                    $state['phase_ends_at_ms'] = 0;
                    $state['active_player_id'] = $state['players'][$first < $second ? 0 : 1]['id'];
                    if ($this->isScanPackageMatch($state)) {
                        $state['session_primary_player_id'] = $state['active_player_id'];
                    }
                }
            } elseif ($state['phase'] === 'answer_primary') {
                if (($state['answer_policy'] ?? null) === 'least_cards_only') {
                    $this->resolveQuestion($state, $room, 'Waktu jawab habis. Soal selesai tanpa poin dan tanpa lemparan.', $state['active_player_id'] ?? null, 'timeout', resolvedAtMs: $expired);
                } else {
                    $this->steal($state, $expired);
                }
            } else {
                $this->resolveQuestion($state, $room, 'Timer lemparan habis. Tidak ada poin pada soal ini.', $state['active_player_id'] ?? null, 'timeout', null, 0);
            }
            $state['version']++;
            $changed = true;
        }

        return $changed;
    }

    private function finish(array &$state, CranialRoom $room, ?int $finishedAtMs = null): void
    {
        $scores = array_column($state['players'], 'score');
        $winner = $scores[0] === $scores[1] ? null : $state['players'][$scores[0] > $scores[1] ? 0 : 1]['id'];
        $attributes = [
            'id' => (string) Str::uuid(),
            'cranial_room_id' => $room->id,
            'match_index' => $state['match_index'],
            'winner_player_id' => $winner,
            'scores' => array_map(fn (array $p): array => Arr::only($p, ['id', 'name', 'score']), $state['players']),
        ];
        if (Schema::hasColumn('cranial_match_results', 'answer_reviews')) {
            $attributes['answer_reviews'] = array_values(is_array($state['match_answer_reviews'] ?? null) ? $state['match_answer_reviews'] : []);
        }
        if (Schema::hasColumns('cranial_match_results', ['duration_ms', 'scanned_materials'])) {
            $startedAtMs = $state['match_started_at_ms'] ?? null;
            $attributes['duration_ms'] = $startedAtMs === null ? null : max(0, ($finishedAtMs ?? $this->time()) - $startedAtMs);
            $attributes['scanned_materials'] = $state['match_scanned_materials'] ?? null;
        }
        $result = CranialMatchResult::create($attributes);
        $state['result_id'] = $result->id;
        $state['winner_player_id'] = $winner;
        $state['phase'] = 'finished';
        $state['phase_ends_at_ms'] = 0;
        $state['notice'] = 'Hasil tersimpan di server. Lihat Ulasan Jawaban atau Leaderboard terbaru.';
    }

    private function buildResultSummary(array $state, CranialRoom $room, string $player): array
    {
        $resultId = $state['result_id'] ?? null;
        if (! is_string($resultId) || $resultId === '' || ! Schema::hasColumn('cranial_match_results', 'answer_reviews')) {
            return ['available' => false, 'correct' => 0, 'wrong' => 0, 'skipped' => 0, 'timeout' => 0];
        }
        $rawReviews = CranialMatchResult::query()
            ->whereKey($resultId)
            ->where('cranial_room_id', $room->id)
            ->value('answer_reviews');
        if (is_string($rawReviews)) {
            $rawReviews = json_decode($rawReviews, true);
        }
        if (! is_array($rawReviews)) {
            return ['available' => false, 'correct' => 0, 'wrong' => 0, 'skipped' => 0, 'timeout' => 0];
        }
        $summary = ['available' => true, 'correct' => 0, 'wrong' => 0, 'skipped' => 0, 'timeout' => 0];
        foreach ($rawReviews as $entry) {
            if (! is_array($entry) || ($entry['owner_player_id'] ?? null) !== $player) {
                continue;
            }
            $status = (string) ($entry['status'] ?? '');
            if (array_key_exists($status, $summary)) {
                $summary[$status]++;
            }
        }

        return $summary;
    }

    private function snapshot(CranialRoom $room, string $player): array
    {
        $state = $room->state;
        $public = Arr::only($state, [
            'version', 'phase', 'phase_ends_at_ms', 'round_id', 'host_player_id', 'active_player_id',
            'total_cards', 'notice', 'winner_player_id', 'result_id',
            'match_policy', 'answer_policy', 'scan_session_limit', 'questions_per_scan', 'question_limit',
            'scan_sessions_completed', 'question_in_session', 'questions_completed',
        ]);
        $public['room_id'] = $room->id;
        $public['code'] = $room->code;
        $public['server_time_ms'] = $this->time();
        $public['can_continue_round'] = $this->canContinueRound($state, $player);
        $public['players'] = array_map(fn (array $p): array => Arr::only($p, ['id', 'name', 'ready', 'count_submitted', 'remaining_cards', 'score']), $state['players']);
        $public['question'] = in_array($state['phase'], ['answer_primary', 'answer_steal', 'round_result'], true) ? $state['question'] : null;
        $public['uno'] = $state['uno'] === null ? null : $this->uno->project($state['uno'], $player, in_array($state['phase'], ['card_play', 'tie_extension'], true));
        if ($state['phase'] === 'finished') {
            $public['result_summary'] = $this->buildResultSummary($state, $room, $player);
        }

        return $public;
    }

    private function reply(CranialRoom $room, string $player): JsonResponse
    {
        return response()->json(['data' => $this->snapshot($room, $player)])->header('Cache-Control', 'no-store');
    }
}
