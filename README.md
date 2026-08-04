# Jobberwocky - Decoupled Job Opportunity REST API

[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![SQLite](https://img.shields.io/badge/SQLite-PDO-003B57?style=flat&logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat&logo=docker&logoColor=white)](https://www.docker.com/)
[![PHPUnit](https://img.shields.io/badge/PHPUnit-10.5-3C9CD7?style=flat&logo=phpunit&logoColor=white)](https://phpunit.de/)
[![OpenAPI](https://img.shields.io/badge/OpenAPI-3.0-85EA2D?style=flat&logo=openapi-initiative&logoColor=black)](https://swagger.io/)

**Jobberwocky** is a lightweight, high-performance REST API built in native Object-Oriented PHP 8.3. It acts as a decoupled job repository platform allowing companies to post job opportunities, candidates to search positions across aggregated internal and external job sources, and subscribers to receive automated email notifications when matching job alerts are posted.

---

## 🏛️ Architecture & Design Rationale (ADR)

### Why Native OOP PHP 8.3 (No Heavy Frameworks)?
For a focused microservice with 3–4 core REST endpoints, introducing a monolithic framework (such as Laravel or Symfony) adds substantial boilerplate (Blade engines, Eloquent ORM overhead, complex migration tools, session middleware) without providing direct business value.

Applied Principles:
* **KISS (Keep It Simple, Stupid)**: Clean, maintainable code targeted directly at business rules.
* **YAGNI (You Aren't Gonna Need It)**: Eliminates framework bloat and unnecessary abstractions.
* **Core Mastery**: Writing the API in native object-oriented PHP demonstrates strong grasp of HTTP standards (`200`, `201`, `400`, `422`), routing mechanisms, PDO database interaction, and clean separation of concerns.

---

## 🎨 Design Patterns Applied

### 1. Adapter Pattern (`ExtraSourceJobAdapter`)
* **Problem**: The third-party `jobberwocky-extra-source` API returns job listings in a messy, unstructured JSON format.
* **Solution**: Implemented `JobProviderInterface` and `ExtraSourceJobAdapter` to fetch, sanitize, and transform heterogeneous third-party responses into unified `Job` domain entities (`JobDTO`).
* **Benefit**: Protects our core domain logic from external API shifts (Open/Closed SOLID Principle).

### 2. Repository Pattern (`SqliteJobRepository` & `InMemoryJobRepository`)
* **Problem**: Data persistence needs to be decoupled from business logic and easily testable.
* **Solution**: `JobRepositoryInterface` defines persistence contracts. `SqliteJobRepository` uses native `PDO` with prepared statements to prevent SQL injection. `InMemoryJobRepository` is used in unit testing for zero-disk, ultra-fast test execution.

### 3. Observer / Event-Driven Job Alerts (`JobAlertService`)
* **Problem**: Automatically notify candidates when a newly posted job matches their search interest.
* **Solution**: Upon creating a job position via `POST /jobs`, `JobAlertService` evaluates active candidate subscriptions (`POST /subscriptions`), filters matching keywords, and triggers transactional emails via `MailerInterface`.

### 4. Multi-Driver Mailer Strategy (`MailerInterface`)
* **`MailtrapMailer`**: Delivers HTML and plain-text transactional emails via the Mailtrap REST API (`https://send.api.mailtrap.io/api/send`) using native cURL (`CurlHttpClient`).
* **`LogMailer`**: Automatic fallback when Mailtrap credentials are omitted; prints formatted email logs directly to stdout (`docker compose logs -f`).
* **`FakeMailer`**: Memory driver for isolated automated testing without network calls.

---

## 🚀 Quick Start with Docker

### Prerequisites
* [Docker](https://www.docker.com/) and [Docker Compose](https://docs.docker.com/compose/)
* **External Source Repository**: Clone `jobberwocky-extra-source-v2` alongside this project directory.

> 💡 **Important Setup Note on `docker-compose.yml`**:
> The orchestrated `docker-compose.yml` builds the `extra-source` container using the build context `../jobberwocky-extra-source-v2` (sibling directory). Ensure both repositories are cloned in the same parent directory:
>
> ```bash
> # Directory Structure:
> # ├── jobberwocky-extra-source-v2/
> # └── hp-dev-jobberwocky_ramonsebastianluna_241447/
>
> # If not cloned yet, run:
> git clone https://github.com/avatureta/jobberwocky-extra-source-v2 ../jobberwocky-extra-source-v2
> ```

### 1. Spin up the application stack
```bash
docker compose up -d --build
```

This starts two orchestrated services:
1. `app`: The Jobberwocky REST API (`http://localhost:8000`).
2. `extra-source`: The third-party job provider API service (`http://localhost:8080`).

> 🛡️ **Graceful Degradation**: If `extra-source` is unavailable, Jobberwocky gracefully catches the failure, logs a warning, and continues returning internal job search results without crashing.

### 2. Verify Health Status
```bash
curl http://localhost:8000/health
```
Response:
```json
{
  "status": "healthy",
  "timestamp": "2026-08-04T18:25:00Z"
}
```

---

## 🧪 Automated Testing Suite

The project includes 100% automated test coverage built with **PHPUnit 10**.

### Run Tests via Docker
```bash
docker compose run --rm app vendor/bin/phpunit
```

### Test Suite Summary
```text
OK (35 tests, 148 assertions)
```
Covers Domain Entities, SQLite Repositories, Third-Party Adapters, Search Services, Controllers, Mailtrap/Log Mailers, and Event-Driven Job Alerts.

---

## 📖 API Documentation & Exploration

### Interactive Swagger UI
Access the interactive OpenAPI documentation directly in your browser:
* **URL**: `http://localhost:8000/docs`

### API Specifications
* **OpenAPI 3.0 Specification**: [`docs/openapi.yaml`](docs/openapi.yaml)
* **Postman Collection**: [`docs/postman_collection.json`](docs/postman_collection.json)

---

## 📡 API Endpoints Overview

| Method | Endpoint | Description | Payload / Query Parameters |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Service health status | None |
| `POST` | `/jobs` | Create a new internal job post | `{ "title": "PHP Engineer", "description": "...", "company": "Avature" }` |
| `GET` | `/jobs` | Search jobs (Aggregated: SQLite + Extra Source) | `?q=PHP` or `?query=Senior` |
| `POST` | `/subscriptions` | Subscribe candidate for job alerts | `{ "email": "candidate@example.com", "search_term": "PHP" }` |

---

## 📁 Project Folder Structure

```text
.
├── docker/                  # Nginx and PHP runtime configurations
├── docs/                    # OpenAPI 3.0 specs and Postman Collection
│   ├── openapi.yaml
│   └── postman_collection.json
├── public/                  # Public web root / Front Controller
│   ├── docs/                # Interactive Swagger UI (CDN loaded)
│   │   └── index.html
│   └── index.php            # Entry point & HTTP Router
├── src/
│   ├── Controllers/         # HTTP Handlers (Job, Subscription, Health)
│   ├── Domain/              # Entities, DTOs & Contracts
│   ├── Infrastructure/      # SQLite PDO, Adapters, Mailers, HttpClient
│   ├── Services/            # Business Services (SearchJobService, JobAlertService)
│   ├── Views/               # HTML/Plain Text Email Templates
│   └── Router.php           # Lightweight HTTP Router
├── tests/                   # PHPUnit Unit & Integration Tests
├── docker-compose.yml       # App + Extra Source container orchestration
├── Dockerfile               # Production PHP 8.3 CLI container image
├── estrategia.md            # Architectural strategy roadmap
└── README.md                # Project documentation & challenge specification
```

---

## 📋 Challenge Specifications & Requirements (Original Brief)

Below is the original technical challenge description provided by **Avature**:

> ### 1. Create a job posting service
> Implement an application that exposes an API that lets users register new job opportunities.
> - The app does not need to persist info on an external database service.
> - Feel free to store jobs in memory or disk (CSV, SQLite, etc).
> - Choose any API style: web‐based, REST, GraphQL, etc.
>
> ### 2. Create a job searching service
> Extend your application to expose another endpoint that lets users find job opportunities from the service you have already created.
>
> ### 3. Create additional sources
> In addition to our internal job service, we want our job-search service to consume data from additional job opportunity sources. To achieve this, we need to consume [jobberwocky-extra-source](https://github.com/avatureta/jobberwocky-extra-source-v2), which, as you may notice, provides data in a rather messy response format. Find the best way to return a response that combines results from multiple sources.
> 
> *NOTE: You must not make any changes to the jobberwocky-extra-source project. You should only run the service and consume its data from your Jobberwocky application.*
>
> ### 4. Create a Job Alerts service (optional)
> Update your application so that it lets candidates subscribe to an email address and be notified whenever a new job is posted. An optional search pattern can be provided as a way to filter job posts.
>
> ---
>
> ### FAQ
>
> * **Do I need to create a UI?**  
>   We will only assess the backend, but you can build one if you feel like it.
>
> * **Does the app require authentication?**  
>   No, it doesn't.
>
> * **What fields should I use for each entity?**  
>   As a developer, we expect that you design the proper structure for each entity, such as the job or the subscription entities.
>
> * **Can I use an external framework?**  
>   Yes, feel free to choose any framework that suits your needs.
>
> * **Which programming language should I use?**  
>   You may use: C++, C#, Python, Java/Kotlin, Javascript/Node/Typescript, PHP, Ruby.
>
> * **In which language should I program?**  
>   English please.
>
> * **Can I resolve the exercise in a fork?**  
>   No, we will only assess solutions in the repository created by Avature.
