<?php

return [
    /**
     * Authoritative match policy: 5 successful scan sessions × 2 distinct questions each = 10 total.
     * question_limit is derived from scan_session_limit × questions_per_scan and is not a standalone rule.
     */
    'match_policy' => 'scan_packages_v1',
    'scan_session_limit' => 5,
    'questions_per_scan' => 2,
    'question_limit' => 10,

    /**
     * Explicit administrator email allowlist (normalized lowercase).
     * Fail-closed: when empty, no user account is granted admin access.
     * Configure via comma-separated CRANIAL_ADMIN_EMAILS in the host environment.
     *
     * @var list<string>
     */
    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('CRANIAL_ADMIN_EMAILS', '')),
    ))),

    /**
     * Future cutover flag for legacy GET /api/cards answer-key responses.
     * Even if enabled, staging and production must NEVER expose public keys.
     */
    'expose_legacy_card_keys' => (bool) env('CRANIAL_EXPOSE_LEGACY_CARD_KEYS', false),
];
