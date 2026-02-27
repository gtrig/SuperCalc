# SuperCalc

API-driven calculator built with **Laravel 12** (backend) and **Vue 3** (frontend), powered by CalcTek.

## Features

- **Expression evaluation** — supports `+`, `-`, `*`, `/`, `^` (exponentiation), `sqrt()`, parentheses, and implicit multiplication
- **Recursive descent parser** — no regex; handles operator precedence, right-associative exponentiation, unary minus, and deeply nested expressions
- **Calculation history** — every result is stored and displayed in a ticker-tape panel with cursor-based pagination
- **Delete & clear** — remove individual calculations or wipe the entire history
- **Modern UI** — dark-themed calculator interface with clickable buttons, keyboard shortcuts, copy-to-clipboard, and expression reuse from history

## Tech Stack

| Layer           | Technology                             |
| --------------- | -------------------------------------- |
| Backend         | Laravel 12, PHP 8.2+                   |
| Frontend        | Vue 3 SPA, Vite, TailwindCSS v4, Axios |
| Database        | MySQL (via Laravel Sail)               |
| Testing         | PHPUnit (SQLite in-memory)             |
| Static Analysis | Larastan (level 5)                     |
| Code Style      | Laravel Pint, Rector                   |
| Dev Environment | Laravel Sail (Docker)                  |

## Getting Started

### Prerequisites

- Docker & Docker Compose
- Node.js & npm

### Setup

```bash
# Clone the repo and enter the directory
cp .env.example .env

# Start Sail
./vendor/bin/sail up -d

# Install dependencies and build
./vendor/bin/sail composer install
npm install && npm run build

# Generate app key and run migrations
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

### Development

```bash
# Start Sail containers
./vendor/bin/sail up -d

# Run Vite dev server (hot reload)
npm run dev
```

The application is available at **http://localhost**.

## API Endpoints

| Method   | URI                      | Description                                              |
| -------- | ------------------------ | -------------------------------------------------------- |
| `POST`   | `/api/calculate`         | Evaluate an expression and store the result              |
| `GET`    | `/api/calculations`      | List calculation history (cursor-paginated, 10 per page) |
| `DELETE` | `/api/calculations/{id}` | Delete a single calculation                              |
| `DELETE` | `/api/calculations`      | Clear all calculations                                   |

### Example Request

```bash
curl -X POST http://localhost/api/calculate \
  -H "Content-Type: application/json" \
  -d '{"expression": "(2+3)*4"}'
```

```json
{
    "id": 1,
    "expression": "(2+3)*4",
    "result": 20,
    "created_at": "2026-02-27T21:00:00.000000Z"
}
```

## Running Tests

```bash
# Full test suite (uses SQLite in-memory)
./vendor/bin/sail test

# Static analysis
./vendor/bin/phpstan analyse

# Code style check
./vendor/bin/pint --test

# Automated refactoring (dry run)
./vendor/bin/rector process --dry-run
```

## Project Structure

```
app/
├── Http/Controllers/Api/
│   └── CalculationController.php   # API endpoints
├── Models/
│   └── Calculation.php             # Eloquent model
└── Services/
    └── CalculationService.php      # Recursive descent parser & arithmetic

resources/js/
├── App.vue                         # Root layout (header, footer, wiring)
├── components/
│   ├── Calculator.vue              # Calculator input, buttons, result display
│   └── TickerTape.vue              # Scrollable calculation history

tests/
├── Feature/                        # API integration tests
└── Unit/
    └── CalculationServiceTest.php  # Parser & arithmetic unit tests
```
