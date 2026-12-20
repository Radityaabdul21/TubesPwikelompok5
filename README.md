<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## Game API

Run database migrations and load the sample brain materials:

```powershell
php artisan migrate --seed
php artisan serve --host 0.0.0.0
```

The API uses JSON. In Postman, set `Accept: application/json` and use `http://127.0.0.1:8000/api` as the base URL:

| Resource | Methods | Endpoint |
| --- | --- | --- |
| Brain materials | GET, POST, GET by ID, PUT/PATCH, DELETE | `/materials` |
| Quiz cards | GET, POST, GET by ID, PUT/PATCH, DELETE | `/cards` |
| Leaderboard | GET, POST, DELETE by ID | `/leaderboard` |

Example material payload:

```json
{
  "name": "Lobus Frontal",
  "category": "Korteks",
  "card_set": "6 & 12",
  "description": "Mengatur pengambilan keputusan dan gerak sadar."
}
```

Material and quiz-card data are separate resources: Unity can load descriptive material from `/materials` and quiz questions/options from `/cards`. The sample materials are seeded by `DatabaseSeeder`; leaderboard entries are submitted to `/leaderboard` after a game round.

To add quiz questions from the web admin, open `http://127.0.0.1:8000/admin` and select **Bank Soal**. Fill in the nerve code, material name, question, four answer options, correct option, and points. The form saves to the same `cards` table used by `/api/cards`.

### Suggested Unity integration stages

1. Verify GET/POST/PUT/DELETE and validation responses in Postman.
2. Read materials and quiz cards from Unity with `UnityWebRequest`, parse JSON into serializable C# data types, and show a loading/error state.
3. Submit the player's name and score to `/leaderboard`, then refresh the ranking.
4. Before release, add player identity/authentication and server-side score validation. For Unity WebGL, configure CORS for the deployed web origin; native Unity clients generally do not use browser CORS rules.

When testing on a phone or another computer, use the development machine's LAN IP instead of `127.0.0.1`.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
