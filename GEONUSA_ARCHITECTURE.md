# GEONUSA System Architecture

> **GEONUSA — Geothermal Intelligence Platform**
> Developed by Geothermal Energy Nusantara Institute

---

## 1. Platform Overview

GEONUSA is an integrated geothermal intelligence platform designed to centralize, visualize, and analyze Indonesia's geothermal energy data. The platform serves as a comprehensive knowledge hub for geothermal stakeholders — researchers, developers, government agencies, and the public — providing access to geothermal working areas (WKP), field data, well logs, power plant information, research publications, and interactive geospatial mapping.

### Core Mission

- **Centralize** Indonesia's geothermal data into a single, authoritative platform
- **Visualize** geothermal resources through interactive maps and data explorers
- **Empower** researchers and stakeholders with tools for analysis and collaboration
- **Educate** the public about geothermal energy through accessible content

---

## 2. Architecture Pattern

### Modular Monolith

GEONUSA follows a **Modular Monolith** architecture — a single deployable application organized into well-defined, loosely-coupled modules. This approach provides:

- **Simplicity** of deployment and operations (single application)
- **Modularity** of a service-oriented design (clear module boundaries)
- **Performance** of in-process communication (no network overhead between modules)
- **Flexibility** to extract modules into services later if needed

```mermaid
graph TD
    subgraph "GEONUSA Application"
        subgraph "Presentation Layer"
            PUB["Public Website"]
            GIP["Geothermal Intelligence Platform"]
            ADM["Administrative Dashboard"]
        end

        subgraph "Application Layer"
            CTRL["Controllers"]
            REQ["Form Requests"]
            RES["Resources / Transformers"]
            MID["Middleware"]
        end

        subgraph "Domain Modules"
            WKP["WKP Module"]
            FLD["Fields Module"]
            WEL["Wells Module"]
            PWR["PowerPlants Module"]
            RSH["Research Module"]
            ATL["Atlas Module"]
            ACD["Academy Module"]
            EXP["Expedition Module"]
            ADM2["Admin Module"]
        end

        subgraph "Infrastructure Layer"
            DB["Database / Eloquent"]
            CACHE["Cache"]
            STORE["File Storage"]
            QUEUE["Queue"]
            MAIL["Mail"]
        end
    end

    PUB --> CTRL
    GIP --> CTRL
    ADM --> CTRL

    CTRL --> WKP
    CTRL --> FLD
    CTRL --> WEL
    CTRL --> PWR
    CTRL --> RSH
    CTRL --> ATL
    CTRL --> ACD
    CTRL --> EXP
    CTRL --> ADM2

    WKP --> DB
    FLD --> DB
    WEL --> DB
    PWR --> DB
    RSH --> DB
    ATL --> DB
    ACD --> DB
    EXP --> DB

    WKP --> CACHE
    ATL --> CACHE
    ADM2 --> CACHE
```

---

## 3. Platform Sections

### 3.1 Public Website

The public-facing website provides general information about GEONUSA, geothermal energy in Indonesia, and curated data summaries.

| Feature | Description |
|---|---|
| Homepage | Platform overview, key statistics, featured WKPs |
| About | Organization info, mission, team |
| Geothermal Overview | Educational content about geothermal energy |
| News & Updates | Latest developments and publications |
| Contact | Contact forms and organization details |

### 3.2 Geothermal Intelligence Platform

The core data platform providing interactive tools for exploring and analyzing geothermal data.

| Feature | Description |
|---|---|
| WKP Database | Browse, search, and filter all geothermal working areas |
| WKP Detail | Comprehensive WKP profiles with fields, wells, plants |
| Geothermal Atlas | Interactive map with multiple data layers and spatial queries |
| Field Explorer | Detailed geothermal field data and analysis |
| Well Explorer | Well data browser with filtering and comparison |
| Power Plant Explorer | Power plant directory with unit-level details |
| Research Repository | Publications, datasets, and document library |
| Data Explorer | Dataset browser with download capabilities |
| Academy | Educational resources and learning materials |
| Expedition | Field expedition documentation and planning |

### 3.3 Administrative Dashboard

Back-office tools for platform management and data curation.

| Feature | Description |
|---|---|
| Dashboard | Key metrics, recent activity, system health |
| WKP Management | CRUD operations for geothermal working areas |
| Data Management | Manage fields, wells, plants, manifestations |
| Research Management | Manage publications, datasets, documents |
| User Management | User accounts, roles, permissions |
| Organization Management | Partner and stakeholder organizations |
| Audit Logs | System activity and change tracking |
| Settings | Platform configuration and preferences |

---

## 4. Technology Stack

### Backend

| Technology | Version | Purpose |
|---|---|---|
| **Laravel** | 13.x | PHP framework — routing, ORM, auth, queues, caching |
| **PHP** | 8.4+ | Server-side language |
| **Sanctum** | Latest | API token authentication and SPA session auth |
| **Spatie Permissions** | Latest | Role & permission management (if needed beyond Policies) |

### Frontend

| Technology | Version | Purpose |
|---|---|---|
| **Vue 3** | 3.x | Reactive UI framework (Composition API + `<script setup>`) |
| **Inertia.js** | Latest | SPA-like navigation without building a separate API |
| **TypeScript** | 5.x | Type-safe JavaScript |
| **Tailwind CSS** | 4.x | Utility-first CSS framework |
| **Vite** | 8.x | Build tool and dev server |

### Mapping & Geospatial

| Technology | Purpose |
|---|---|
| **MapLibre GL JS** | Open-source map rendering (WebGL) |
| **PostGIS** | Spatial queries and geometry storage (production) |
| **GeoJSON** | Data interchange format for spatial data |
| **Turf.js** | Client-side geospatial analysis |

### Database

| Environment | Database | Notes |
|---|---|---|
| **Development** | SQLite | Zero-config, file-based, fast local dev |
| **Production** | PostgreSQL + PostGIS | Full spatial query support, robust scaling |

### Infrastructure

| Component | Strategy |
|---|---|
| **File Storage** | Local disk initially → S3-compatible (MinIO / AWS S3) |
| **Cache** | Database cache driver initially → Redis |
| **Queue** | Database queue initially → Redis |
| **Search** | Scout with database driver initially → Meilisearch |

---

## 5. Module Structure

Each domain module follows a consistent internal structure within the Laravel application:

```
app/
├── Models/
│   ├── Wkp.php
│   ├── GeothermalField.php
│   ├── GeothermalWell.php
│   ├── PowerPlant.php
│   ├── PowerPlantUnit.php
│   ├── GeothermalManifestation.php
│   ├── Infrastructure.php
│   ├── GeothermalProject.php
│   ├── ResearchPublication.php
│   ├── Dataset.php
│   ├── Document.php
│   ├── Developer.php
│   ├── Operator.php
│   ├── Organization.php
│   ├── DataSource.php
│   └── AuditLog.php
├── Http/
│   ├── Controllers/
│   │   ├── Public/           # Public website controllers
│   │   ├── Platform/         # Intelligence platform controllers
│   │   ├── Admin/            # Admin dashboard controllers
│   │   └── Api/              # API controllers (v1)
│   ├── Requests/             # Form request validation
│   ├── Resources/            # API resources / transformers
│   └── Middleware/
├── Policies/                 # Authorization policies per model
├── Services/                 # Business logic services
├── Enums/                    # PHP enums for status types
├── Actions/                  # Single-purpose action classes
├── Observers/                # Model observers (audit, cache)
└── Traits/                   # Shared model traits
```

### Module Descriptions

| Module | Responsibility |
|---|---|
| **WKP** | Core module — geothermal working area management, search, filtering |
| **Fields** | Geothermal field data within WKPs |
| **Wells** | Well data management, well types, drilling information |
| **PowerPlants** | Power plant and unit management, capacity tracking |
| **Research** | Publications, datasets, documents, data sources |
| **Atlas** | Interactive map, layer management, spatial queries |
| **Academy** | Educational content, learning resources, tutorials |
| **Expedition** | Field expedition management, documentation, planning |
| **Admin** | Dashboard, user/org management, audit logs, settings |

---

## 6. Routing Architecture

### Route Groups

```php
// Public Website (web middleware, no auth)
Route::prefix('/')->group(/* Homepage, About, Contact */);

// Geothermal Intelligence Platform (web + auth optional)
Route::prefix('/platform')->group(/* WKP, Atlas, Explorers */);

// Admin Dashboard (web + auth + admin role)
Route::prefix('/admin')->middleware(['auth', 'role:admin'])->group(/* CRUD, Management */);

// API v1 (api middleware, Sanctum auth)
Route::prefix('/api/v1')->middleware(['api'])->group(/* REST endpoints */);
```

### URL Structure

| Section | Pattern | Example |
|---|---|---|
| Public | `/{page}` | `/`, `/about`, `/contact` |
| Platform | `/platform/{resource}` | `/platform/wkp`, `/platform/atlas` |
| Platform Detail | `/platform/{resource}/{slug}` | `/platform/wkp/kamojang` |
| Admin | `/admin/{resource}` | `/admin/wkp`, `/admin/users` |
| API | `/api/v1/{resource}` | `/api/v1/wkp`, `/api/v1/fields` |

---

## 7. API Design

### Principles

- **RESTful** — Standard HTTP methods and status codes
- **Versioned** — `/api/v1/` prefix with version in URL
- **Paginated** — Cursor-based or offset pagination with configurable page sizes
- **Filterable** — Query parameter filtering (`?status=operational&province=Jawa Barat`)
- **Sortable** — Multi-field sorting (`?sort=-installed_capacity_mw,name`)
- **Searchable** — Full-text search (`?search=kamojang`)
- **Spatial** — GeoJSON responses for geometry fields, bounding box queries

### Spatial Query Support

```
GET /api/v1/wkp?bounds=-8.5,105.0,-6.0,115.0    # Bounding box
GET /api/v1/wkp?near=-7.5,110.0&radius=50km      # Proximity search
GET /api/v1/wkp?province=Jawa+Barat               # Administrative filter
GET /api/v1/wkp/{id}/geojson                       # GeoJSON export
```

### Standard Response Format

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 25,
    "total": 150,
    "last_page": 6
  },
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": "..."
  }
}
```

---

## 8. Authentication & Security

### Authentication

| Method | Use Case |
|---|---|
| **Session-based** (Sanctum SPA) | Web application (Inertia.js pages) |
| **Token-based** (Sanctum API) | API consumers, external integrations |

### Authorization

- **Policies** — Per-model authorization logic (`WkpPolicy`, `DatasetPolicy`)
- **Gates** — Application-wide permission checks
- **RBAC** — Role-based access control (admin, researcher, partner, user)
- **Middleware** — Route-level protection (`auth`, `role:admin`, `verified`)

### Security Measures

| Measure | Implementation |
|---|---|
| CSRF Protection | Laravel built-in CSRF tokens for all state-changing requests |
| Input Validation | Form Request classes with strict validation rules |
| SQL Injection | Eloquent ORM parameterized queries |
| XSS Prevention | Vue.js automatic escaping + `{{ }}` template syntax |
| Mass Assignment | `$fillable` / `$guarded` on all models |
| Rate Limiting | Throttle middleware on API and auth routes |
| Audit Logging | Model observers recording all CRUD operations |
| HTTPS | Enforced in production via `ForceHttps` middleware |
| CORS | Configured for allowed origins only |
| Content Security Policy | Headers configured for production |

---

## 9. Storage Strategy

### Phase 1 — Local Storage

```
storage/
├── app/
│   ├── public/          # Publicly accessible files
│   │   ├── logos/        # Organization/developer logos
│   │   ├── images/       # Content images
│   │   └── exports/      # Generated exports
│   ├── research/         # Research publications (PDFs)
│   ├── datasets/         # Dataset files (CSV, GeoJSON, etc.)
│   ├── documents/        # General documents
│   └── geospatial/       # Shapefiles, GeoTIFFs, KML
```

### Phase 2 — S3-Compatible Storage

Migrate to S3-compatible object storage (AWS S3 or MinIO) using Laravel's filesystem abstraction. No code changes required — only configuration updates.

---

## 10. Caching Strategy

### Cache Layers

| Layer | Strategy | TTL |
|---|---|---|
| **Database queries** | Model-level caching for expensive queries | 1–24 hours |
| **API responses** | Response caching for public endpoints | 15–60 minutes |
| **GeoJSON tiles** | Pre-generated map tile data | 1–24 hours |
| **Statistics** | Aggregated counts and summaries | 1 hour |
| **Configuration** | Cached config and routes | Until deployment |

### Evolution Path

| Phase | Driver | Notes |
|---|---|---|
| **Development** | `database` | Zero additional infrastructure |
| **Production v1** | `database` | Simple, reliable, sufficient for moderate load |
| **Production v2** | `redis` | When performance demands in-memory caching |

---

## 11. Deployment Architecture

```mermaid
graph LR
    subgraph "Client"
        BR["Browser"]
    end

    subgraph "Server"
        NG["Nginx / Caddy"]
        APP["Laravel App<br/>(PHP-FPM)"]
        QUEUE["Queue Worker"]
        SCHED["Task Scheduler"]
    end

    subgraph "Data Stores"
        PG["PostgreSQL<br/>+ PostGIS"]
        REDIS["Redis<br/>(Cache + Queue)"]
        S3["S3 / MinIO<br/>(File Storage)"]
    end

    BR -->|HTTPS| NG
    NG -->|FastCGI| APP
    APP --> PG
    APP --> REDIS
    APP --> S3
    QUEUE --> PG
    QUEUE --> REDIS
    SCHED --> APP
```

---

## 12. Development Workflow

### Local Development

```bash
# Start development servers
composer run dev          # Starts PHP server + Vite + queue worker

# Or individually
php artisan serve         # Laravel dev server
npm run dev               # Vite HMR dev server
php artisan queue:work    # Queue worker
```

### Code Quality

| Tool | Purpose |
|---|---|
| **Laravel Pint** | PHP code style (PSR-12) |
| **PHPStan / Larastan** | Static analysis |
| **Pest** | Testing framework |
| **ESLint** | TypeScript/Vue linting |
| **Prettier** | Frontend code formatting |

### Testing Strategy

| Level | Tool | Coverage |
|---|---|---|
| Unit Tests | Pest | Models, Services, Actions |
| Feature Tests | Pest | HTTP, Controllers, Middleware |
| Browser Tests | Playwright / Dusk | Critical user flows |
| API Tests | Pest | All API endpoints |

---

## 13. Key Design Decisions

| Decision | Rationale |
|---|---|
| **Modular Monolith** over Microservices | Team size, deployment simplicity, iteration speed |
| **Inertia.js** over SPA + API | Reduced boilerplate, server-driven routing, type-safe props |
| **SQLite for dev** | Zero-config local development, fast CI pipelines |
| **PostGIS for production** | Industry-standard spatial database, complex geometry support |
| **MapLibre** over Mapbox | Open-source, no vendor lock-in, self-hostable tiles |
| **Local storage first** | Simplify initial deployment, migrate to S3 when needed |
| **Database cache first** | Reduce infrastructure complexity, upgrade to Redis when needed |
| **Sanctum** over Passport | Simpler token management, built-in SPA session support |
