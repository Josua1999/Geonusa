# GEONUSA Development Roadmap

> Strategic development plan for the GEONUSA Geothermal Intelligence Platform.

---

## Roadmap Overview

```mermaid
graph LR
    P0["Phase 0<br/>Foundation"]
    P1["Phase 1<br/>MVP"]
    P2["Phase 2<br/>Data Intelligence"]
    P3["Phase 3<br/>Knowledge Platform"]
    P4["Phase 4<br/>Advanced Intelligence"]
    P5["Phase 5<br/>Advanced Geospatial"]

    P0 --> P1 --> P2 --> P3 --> P4 --> P5

    style P0 fill:#004D31,color:#fff,stroke:#004D31
    style P1 fill:#21C284,color:#fff,stroke:#21C284
    style P2 fill:#11D876,color:#fff,stroke:#11D876
    style P3 fill:#3B82F6,color:#fff,stroke:#3B82F6
    style P4 fill:#F59E0B,color:#fff,stroke:#F59E0B
    style P5 fill:#EF4444,color:#fff,stroke:#EF4444
```

---

## Phase 0 — Foundation *(Current)*

> Establish project infrastructure, architecture, database, design system, authentication, and admin foundation.

### Objectives

- Set up a solid, well-architected codebase that supports long-term development
- Establish database schema and migrations for all core entities
- Implement authentication and role-based access control
- Build the admin panel foundation for data management
- Define and document the design system

### Deliverables

| # | Deliverable | Description | Status |
|---|---|---|---|
| 0.1 | **Project Setup** | Laravel 13 project with Vue 3, Inertia.js, TypeScript, Tailwind CSS 4, Vite 8 | ⬜ |
| 0.2 | **Architecture Documentation** | System architecture, database schema, design system, roadmap, data governance docs | ⬜ |
| 0.3 | **Database Schema & Migrations** | All tables, enums, indexes, relationships as defined in `GEONUSA_DATABASE_SCHEMA.md` | ⬜ |
| 0.4 | **Design System Setup** | Tailwind configuration, color palette, typography, base components | ⬜ |
| 0.5 | **Authentication** | Sanctum-based login, registration, email verification, password reset | ⬜ |
| 0.6 | **RBAC Implementation** | User roles (admin, researcher, partner, user), policies, gates, middleware | ⬜ |
| 0.7 | **Admin Layout** | Admin dashboard layout with sidebar navigation, breadcrumbs, responsive design | ⬜ |
| 0.8 | **Admin Dashboard** | Overview stats, recent activity, system health indicators | ⬜ |
| 0.9 | **User Management** | Admin CRUD for users, role assignment, organization linking | ⬜ |
| 0.10 | **Organization Management** | Admin CRUD for organizations with types and details | ⬜ |
| 0.11 | **Developer/Operator Management** | Admin CRUD for developer and operator companies | ⬜ |
| 0.12 | **Audit Logging** | Model observers for tracking all data changes with user, IP, timestamps | ⬜ |
| 0.13 | **Seeder Data** | Initial seed data for WKP, developers, operators, and reference data | ⬜ |

### Technical Foundation

- [x] Modular monolith architecture pattern
- [ ] PHPStan / Larastan static analysis configured
- [ ] Pest testing framework set up with base test cases
- [ ] Laravel Pint code style enforcement
- [ ] ESLint + Prettier for TypeScript/Vue
- [ ] CI pipeline configuration (GitHub Actions)
- [ ] Environment configuration (dev, staging, production)

---

## Phase 1 — MVP

> Deliver the minimum viable product: public homepage, WKP database with directory and detail pages, interactive Geothermal Atlas, search, filtering, and admin WKP management.

### Objectives

- Launch the public-facing website with essential information
- Provide a searchable, filterable WKP directory
- Deliver the Geothermal Atlas with interactive mapping
- Enable admin users to manage WKP data through the dashboard

### Deliverables

| # | Deliverable | Description |
|---|---|---|
| 1.1 | **Public Homepage** | Hero section, key statistics (total WKP, installed capacity, etc.), featured WKPs, platform introduction |
| 1.2 | **Public Layout** | Navbar, footer, responsive layout, about page, contact page |
| 1.3 | **WKP Directory** | Paginated, searchable, filterable listing of all published WKPs with status badges |
| 1.4 | **WKP Detail Page** | Comprehensive WKP profile: overview, location, status, developer, fields, wells, capacity, map embed |
| 1.5 | **Geothermal Atlas** | Full-screen interactive map with MapLibre GL: WKP boundaries, point features, popups, layer controls |
| 1.6 | **Atlas Layers** | WKP polygons, power plants, wells (by type), manifestations — with toggle controls |
| 1.7 | **Search & Filters** | Global search, filter by province, island, status, developer, capacity range |
| 1.8 | **Admin WKP Management** | Full CRUD for WKP records: create, edit, publish/unpublish, soft delete, restore |
| 1.9 | **Admin Data Import** | CSV/JSON import tool for bulk WKP data loading |
| 1.10 | **API v1 — WKP** | RESTful API for WKP data: list, detail, search, filter, GeoJSON export |
| 1.11 | **Statistics Dashboard** | Public statistics page: WKP count by status, capacity by island, development timeline |

### Key Metrics (MVP Success Criteria)

- [ ] All known WKPs loaded and visible on the atlas
- [ ] WKP search returns results in < 500ms
- [ ] Atlas loads and renders in < 3 seconds on average connection
- [ ] Admin can create and publish a new WKP in < 5 minutes
- [ ] Mobile-responsive across all pages

---

## Phase 2 — Data Intelligence

> Expand data coverage with field, well, and power plant explorers. Add dataset management, geospatial layer management, and a research repository.

### Objectives

- Provide detailed explorers for all geothermal entities
- Enable management and download of datasets
- Implement advanced geospatial layer management for the Atlas
- Build a research publication repository

### Deliverables

| # | Deliverable | Description |
|---|---|---|
| 2.1 | **Field Explorer** | Browse, search, and filter geothermal fields with map integration |
| 2.2 | **Field Detail Page** | Field profile with wells, manifestations, infrastructure, parent WKP |
| 2.3 | **Well Explorer** | Well directory with type filters, depth ranges, temperature data |
| 2.4 | **Well Detail Page** | Well profile with drilling data, measurements, location on map |
| 2.5 | **Power Plant Explorer** | Power plant directory with capacity, status, developer filtering |
| 2.6 | **Power Plant Detail** | Plant profile with unit breakdown, COD timeline, associated WKP |
| 2.7 | **Dataset Explorer** | Browse and download datasets with format and access level filters |
| 2.8 | **Geospatial Layer Management** | Admin tool for managing map layers, styles, visibility, ordering |
| 2.9 | **Research Repository** | Publication listing with search, type filtering, abstract previews |
| 2.10 | **Document Library** | Browse and download documents with access control |
| 2.11 | **Admin Entity CRUD** | Full management for fields, wells, power plants, manifestations, infrastructure |
| 2.12 | **Advanced Atlas Features** | Layer opacity, custom styling, measurement tools, bookmarked views |
| 2.13 | **Data Export** | Export WKP, field, well data as CSV, GeoJSON, KML |
| 2.14 | **API v1 — Extended** | API endpoints for fields, wells, plants, manifestations, datasets |

---

## Phase 3 — Knowledge Platform

> Transform GEONUSA into a knowledge platform with Academy (educational content), a research center, Expedition documentation, knowledge repository, and researcher/organization profiles.

### Objectives

- Provide educational resources about geothermal energy
- Enable researcher collaboration and profile visibility
- Document field expeditions and surveys
- Build a comprehensive knowledge repository

### Deliverables

| # | Deliverable | Description |
|---|---|---|
| 3.1 | **Academy — Learning Hub** | Structured educational content about geothermal energy, organized by topic and level |
| 3.2 | **Academy — Articles** | Authored articles with rich content, images, and embedded data visualizations |
| 3.3 | **Academy — Glossary** | Geothermal terminology glossary with cross-references |
| 3.4 | **Research Center** | Enhanced research repository with citation management, related WKPs |
| 3.5 | **Research Submission** | Researcher-submitted publications with review workflow |
| 3.6 | **Expedition Module** | Field expedition documentation: planning, logs, findings, photos, GPS tracks |
| 3.7 | **Expedition Map** | Expedition routes and locations on the atlas |
| 3.8 | **Knowledge Repository** | Curated knowledge base combining research, datasets, and educational content |
| 3.9 | **Researcher Profiles** | Public researcher profiles with publications, expertise, organization |
| 3.10 | **Organization Profiles** | Public organization profiles with associated WKPs, projects, researchers |
| 3.11 | **Activity Feed** | Platform activity stream: new data, publications, expeditions |
| 3.12 | **Notifications** | User notification system for followed entities and new data |

---

## Phase 4 — Advanced Intelligence

> Add advanced spatial analysis, timeline visualization, analytics dashboards, data integration capabilities, and an API ecosystem for third-party consumers.

### Objectives

- Provide powerful analytical tools for geothermal data
- Enable temporal analysis of geothermal development
- Build an API ecosystem for external integrations
- Implement advanced data integration pipelines

### Deliverables

| # | Deliverable | Description |
|---|---|---|
| 4.1 | **Spatial Analysis Tools** | Distance measurement, area calculation, proximity analysis, overlay analysis |
| 4.2 | **Timeline Visualization** | Temporal exploration of WKP development, capacity growth, drilling history |
| 4.3 | **Analytics Dashboard** | Interactive dashboards with charts: capacity trends, development stats, regional analysis |
| 4.4 | **Comparison Tools** | Side-by-side WKP/field/plant comparison with key metrics |
| 4.5 | **Data Integration** | Automated data ingestion from official sources (ESDM, PLN, etc.) |
| 4.6 | **API Ecosystem** | Developer portal, API keys, rate limiting, webhook support |
| 4.7 | **API v2** | GraphQL or enhanced REST API with advanced querying capabilities |
| 4.8 | **Data Pipeline** | ETL processes for external data sources with validation |
| 4.9 | **Advanced Search** | Full-text search with Meilisearch, faceted navigation, spatial search |
| 4.10 | **Report Generation** | Automated report generation for WKP profiles, regional summaries |
| 4.11 | **Data Monitoring** | Track data freshness, quality metrics, coverage statistics |
| 4.12 | **Collaboration Tools** | Data annotation, comments, bookmarks, shared workspaces |

---

## Phase 5 — Advanced Geospatial

> Push the platform into advanced geospatial territory: subsurface visualization, 3D geological models, reservoir visualization, digital twin concepts, and AI-assisted analysis.

### Objectives

- Visualize subsurface geothermal systems in 3D
- Enable reservoir modeling and simulation visualization
- Build digital twin capabilities for operational WKPs
- Integrate AI for data analysis and prediction

### Deliverables

| # | Deliverable | Description |
|---|---|---|
| 5.1 | **Subsurface Visualization** | Cross-section views, well trajectory visualization, geology layers |
| 5.2 | **3D Geological Models** | Interactive 3D model viewer for geological formations and structures |
| 5.3 | **Reservoir Visualization** | Temperature/pressure distribution maps, fluid flow visualization |
| 5.4 | **Well Log Viewer** | Interactive well log display with multiple parameters |
| 5.5 | **Digital Twin Foundation** | Real-time data integration for operational WKPs with sensor data |
| 5.6 | **Terrain Analysis** | Elevation models, slope analysis, watershed delineation |
| 5.7 | **Remote Sensing Integration** | Satellite imagery integration for surface monitoring |
| 5.8 | **AI Data Assistant** | Natural language queries over geothermal data |
| 5.9 | **Predictive Analytics** | ML models for resource estimation, production forecasting |
| 5.10 | **AR/VR Exploration** | Augmented/virtual reality for subsurface exploration (experimental) |

> [!CAUTION]
> Phase 5 deliverables are aspirational and depend on data availability, partnerships, and computational resources. They will be scoped in detail after Phase 4 completion.

---

## Cross-Phase Concerns

These activities run continuously across all phases:

| Concern | Description |
|---|---|
| **Data Quality** | Continuous verification, source validation, accuracy improvement |
| **Performance** | Query optimization, caching strategy, CDN integration |
| **Security** | Regular audits, dependency updates, penetration testing |
| **Accessibility** | WCAG compliance, keyboard navigation, screen reader support |
| **Documentation** | API docs, user guides, developer documentation |
| **Testing** | Unit, integration, and E2E test coverage expansion |
| **Monitoring** | Error tracking, performance monitoring, uptime alerts |
| **Feedback** | User feedback collection, feature request tracking |

---

## Version History

| Date | Version | Changes |
|---|---|---|
| 2024-01 | 0.1 | Initial roadmap draft |
