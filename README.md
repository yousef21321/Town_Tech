# Sahl Space

Storefront + Laravel API backend, rebranded from FLFL Design.
Style tokens recovered in `style-guide.pdf` / `tokens-6d687d74.css`
(brand orange `#E88900`, ink `#080A0C`, dark `#212631`), logo in `sahl space .jpeg`
(also copied to `frontend/public/logo.jpeg`).

## Run with Docker

```bash
docker compose up -d --build
docker compose logs -f app frontend
```

| Service    | URL                       |
| ---------- | ------------------------- |
| Frontend   | http://localhost:5173     |
| Backend    | http://localhost:8000     |
| phpMyAdmin | http://localhost:8080     |
| MySQL      | localhost:3306 (`sahl_space` / `sahl_secret`) |

First start installs Composer/npm deps, creates `backend/.env`, generates
`APP_KEY`, runs migrations + seeders. Frontend talks to the API through the
Vite proxy (`/api` -> `app:8000`), so `VITE_API_URL` stays empty locally.

Stop: `docker compose down` (add `-v` to wipe the `sahl_db_data` volume).
