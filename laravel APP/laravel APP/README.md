# University Online Examination System

Production-style full stack project built with:
- Backend: Laravel 11 REST API + Sanctum
- Frontend: Vue 3 + Vite + Pinia + Axios + Tailwind CSS
- Database: MySQL (`university_exam_system`)

## Project Structure

- `backend/` Laravel API application
- `frontend/` Vue single-page application

## Backend Setup (XAMPP + PHP 8.2)

1. Create MySQL database:
   - Name: `university_exam_system`
2. Configure environment:
   - `cd backend`
   - `copy .env.example .env`
   - Ensure DB values in `.env` match your MySQL setup.
3. Install dependencies:
   - `composer install`
4. Generate key and run migrations with seed:
   - `php artisan key:generate`
   - `php artisan migrate --seed`
5. Link storage and run API:
   - `php artisan storage:link`
   - `php artisan serve`

Seeded users (password: `password`):
- Admin: `admin@university.test`
- Doctor: `doctor@university.test`

## Frontend Setup

1. `cd frontend`
2. `copy .env.example .env`
3. `npm install`
4. `npm run dev`

## Implemented Core Modules

- Sanctum authentication (register/login/logout/me)
- Role middleware (`admin`, `doctor`, `student`)
- Relational schema for exams, questions, submissions, grades, notifications
- Admin statistics endpoint
- Doctor exam creation/listing
- Student exam start + answer autosave endpoint + submission + auto-grading service
- Vue router guards and role-based pages (Admin/Doctor/Student)
- Axios interceptor with Bearer token handling

## Key API Endpoints

- `POST /api/auth/register`
- `POST /api/auth/login`
- `GET /api/auth/me`
- `POST /api/auth/logout`
- `GET /api/exams`
- `POST /api/exams`
- `POST /api/exams/{exam}/start`
- `POST /api/submissions/{submission}/answers`
- `POST /api/submissions/{submission}/submit`
- `GET /api/admin/stats`
- `GET /api/admin/users`

## Notes

- This scaffold is production-oriented and ready for extension (policies, notifications workers, analytics charts, richer question builder, anti-cheat events).
- If Composer install was interrupted by your terminal tooling, rerun `composer install` in `backend` before running artisan commands.
