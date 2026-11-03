# GEONUSA Database Schema

> Complete database schema documentation for the GEONUSA Geothermal Intelligence Platform.

---

## 1. Schema Overview

The GEONUSA database is organized around the concept of **Wilayah Kerja Panas Bumi (WKP)** — geothermal working areas — as the central entity. All geothermal data (fields, wells, power plants, manifestations, research) links back to a WKP, forming a comprehensive geothermal knowledge graph.

```mermaid
erDiagram
    users ||--o{ audit_logs : "creates"
    users }o--o| organizations : "belongs to"

    organizations ||--o{ users : "has members"

    developers ||--o{ wkp : "develops"
    developers ||--o{ power_plants : "develops"
    operators ||--o{ wkp : "operates"
    operators ||--o{ power_plants : "operates"

    wkp ||--o{ geothermal_fields : "contains"
    wkp ||--o{ geothermal_wells : "contains"
    wkp ||--o{ power_plants : "contains"
    wkp ||--o{ geothermal_manifestations : "contains"
    wkp ||--o{ infrastructure : "contains"
    wkp ||--o{ geothermal_projects : "contains"
    wkp ||--o{ research_publications : "references"
    wkp ||--o{ datasets : "references"
    wkp ||--o{ documents : "references"

    geothermal_fields ||--o{ geothermal_wells : "contains"
    geothermal_fields ||--o{ geothermal_manifestations : "contains"
    geothermal_fields ||--o{ infrastructure : "contains"

    power_plants ||--o{ power_plant_units : "has"

    data_sources ||--o{ wkp : "sourced from"
```

---

## 2. Entity Definitions

### 2.1 `users`

User accounts for platform access and authentication.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique user identifier |
| `name` | `string(255)` | NOT NULL | Full display name |
| `email` | `string(255)` | NOT NULL, UNIQUE | Email address (login) |
| `password` | `string(255)` | NOT NULL | Hashed password (bcrypt) |
| `role` | `enum` | NOT NULL, DEFAULT `'user'` | `admin`, `researcher`, `partner`, `user` |
| `organization_id` | `bigint` | FK → `organizations.id`, NULLABLE | Associated organization |
| `email_verified_at` | `timestamp` | NULLABLE | Email verification timestamp |
| `remember_token` | `string(100)` | NULLABLE | Session remember token |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `email` (unique), `role`, `organization_id`

---

### 2.2 `organizations`

Organizations associated with users, WKPs, and partnerships.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique organization identifier |
| `name` | `string(255)` | NOT NULL | Organization name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `enum` | NOT NULL | `government`, `private`, `academic`, `ngo`, `institute` |
| `description` | `text` | NULLABLE | Organization description |
| `website` | `string(255)` | NULLABLE | Organization website URL |
| `logo_path` | `string(500)` | NULLABLE | Path to logo file in storage |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique), `type`

---

### 2.3 `wkp` (Wilayah Kerja Panas Bumi)

The central entity representing geothermal working areas / concession zones.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique WKP identifier |
| `name` | `string(255)` | NOT NULL | WKP name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `code` | `string(50)` | NULLABLE, UNIQUE | Official WKP code |
| `province` | `string(255)` | NOT NULL | Province name |
| `regency` | `string(255)` | NULLABLE | Regency/City name |
| `island` | `string(100)` | NULLABLE | Island name (Jawa, Sumatera, etc.) |
| `latitude` | `decimal(10,7)` | NULLABLE | Centroid latitude (WGS84) |
| `longitude` | `decimal(11,7)` | NULLABLE | Centroid longitude (WGS84) |
| `geometry` | `geometry(polygon)` | NULLABLE | WKP boundary polygon (SRID 4326) |
| `area_km2` | `decimal(10,2)` | NULLABLE | Area in square kilometers |
| `development_status` | `enum` | NOT NULL, DEFAULT `'unverified'` | See enum below |
| `project_phase` | `string(100)` | NULLABLE | Current project phase description |
| `developer_id` | `bigint` | FK → `developers.id`, NULLABLE | Current developer company |
| `operator_id` | `bigint` | FK → `operators.id`, NULLABLE | Current operator company |
| `elevation_m` | `integer` | NULLABLE | Average elevation in meters |
| `reservoir_type` | `string(100)` | NULLABLE | Reservoir classification |
| `estimated_potential_mwe` | `decimal(10,2)` | NULLABLE | Estimated potential (MWe) |
| `proven_potential_mwe` | `decimal(10,2)` | NULLABLE | Proven/reserved potential (MWe) |
| `data_source` | `string(255)` | NULLABLE | Primary data source reference |
| `source_url` | `string(500)` | NULLABLE | Source document/page URL |
| `source_date` | `date` | NULLABLE | Date of source data |
| `verification_status` | `string(50)` | NULLABLE | Current verification state |
| `verified_by` | `bigint` | FK → `users.id`, NULLABLE | User who verified |
| `verified_at` | `timestamp` | NULLABLE | Verification timestamp |
| `published` | `boolean` | NOT NULL, DEFAULT `false` | Public visibility flag |
| `published_at` | `timestamp` | NULLABLE | When published |
| `description` | `text` | NULLABLE | Detailed WKP description |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete timestamp |

**Development Status Enum:**

| Value | Description |
|---|---|
| `identification` | Initial identification stage |
| `preliminary_survey` | Preliminary survey conducted |
| `exploration` | Exploration drilling phase |
| `feasibility_study` | Feasibility study in progress |
| `development` | Active development |
| `construction` | Construction of facilities |
| `operation` | Operational / producing |
| `inactive` | Inactive or suspended |
| `unverified` | Status not yet verified |

**Indexes:** `slug` (unique), `code` (unique), `province`, `island`, `development_status`, `developer_id`, `operator_id`, `published`, `geometry` (spatial)

---

### 2.4 `geothermal_fields`

Geothermal fields within WKP boundaries.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique field identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NOT NULL | Parent WKP |
| `name` | `string(255)` | NOT NULL | Field name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `code` | `string(50)` | NULLABLE | Official field code |
| `latitude` | `decimal(10,7)` | NULLABLE | Centroid latitude |
| `longitude` | `decimal(11,7)` | NULLABLE | Centroid longitude |
| `geometry` | `geometry` | NULLABLE | Polygon or point geometry (SRID 4326) |
| `area_km2` | `decimal(10,2)` | NULLABLE | Field area in km² |
| `field_type` | `string(100)` | NULLABLE | Field type classification |
| `status` | `string(50)` | NULLABLE | Current field status |
| `description` | `text` | NULLABLE | Field description |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete timestamp |

**Indexes:** `slug` (unique), `wkp_id`, `status`, `geometry` (spatial)

---

### 2.5 `geothermal_wells`

Individual geothermal wells within WKPs and fields.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique well identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NOT NULL | Parent WKP |
| `field_id` | `bigint` | FK → `geothermal_fields.id`, NULLABLE | Parent field (if assigned) |
| `name` | `string(255)` | NOT NULL | Well name/designation |
| `code` | `string(50)` | NULLABLE | Official well code |
| `well_type` | `enum` | NOT NULL | `exploration`, `delineation`, `production`, `injection`, `monitoring` |
| `latitude` | `decimal(10,7)` | NULLABLE | Well latitude |
| `longitude` | `decimal(11,7)` | NULLABLE | Well longitude |
| `geometry` | `geometry(point)` | NULLABLE | Point geometry (SRID 4326) |
| `depth_m` | `decimal(8,2)` | NULLABLE | Total depth in meters |
| `status` | `string(50)` | NULLABLE | Current well status |
| `spud_date` | `date` | NULLABLE | Drilling start date |
| `completion_date` | `date` | NULLABLE | Drilling completion date |
| `temperature_c` | `decimal(6,2)` | NULLABLE | Measured temperature (°C) |
| `pressure_bar` | `decimal(8,2)` | NULLABLE | Measured pressure (bar) |
| `flow_rate` | `decimal(10,2)` | NULLABLE | Flow rate measurement |
| `description` | `text` | NULLABLE | Well description |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete timestamp |

**Indexes:** `wkp_id`, `field_id`, `well_type`, `status`, `geometry` (spatial)

---

### 2.6 `power_plants`

Geothermal power plants, optionally linked to WKPs.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique plant identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NULLABLE | Associated WKP |
| `name` | `string(255)` | NOT NULL | Plant name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `code` | `string(50)` | NULLABLE | Official plant code |
| `latitude` | `decimal(10,7)` | NULLABLE | Plant latitude |
| `longitude` | `decimal(11,7)` | NULLABLE | Plant longitude |
| `geometry` | `geometry(point)` | NULLABLE | Point geometry (SRID 4326) |
| `installed_capacity_mw` | `decimal(10,2)` | NULLABLE | Total installed capacity (MW) |
| `type` | `string(100)` | NULLABLE | Plant type (flash, binary, dry steam, etc.) |
| `status` | `enum` | NOT NULL, DEFAULT `'planning'` | `planning`, `construction`, `operational`, `decommissioned` |
| `commercial_operation_date` | `date` | NULLABLE | COD date |
| `developer_id` | `bigint` | FK → `developers.id`, NULLABLE | Developer company |
| `operator_id` | `bigint` | FK → `operators.id`, NULLABLE | Operator company |
| `description` | `text` | NULLABLE | Plant description |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete timestamp |

**Indexes:** `slug` (unique), `wkp_id`, `status`, `developer_id`, `operator_id`, `geometry` (spatial)

---

### 2.7 `power_plant_units`

Individual generating units within a power plant.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique unit identifier |
| `power_plant_id` | `bigint` | FK → `power_plants.id`, NOT NULL, CASCADE | Parent power plant |
| `name` | `string(255)` | NOT NULL | Unit name |
| `unit_number` | `integer` | NOT NULL | Unit sequence number |
| `capacity_mw` | `decimal(10,2)` | NULLABLE | Unit capacity (MW) |
| `type` | `string(100)` | NULLABLE | Unit type (flash, binary, etc.) |
| `status` | `string(50)` | NULLABLE | Unit operational status |
| `commercial_operation_date` | `date` | NULLABLE | Unit COD date |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `power_plant_id`, (`power_plant_id`, `unit_number`) unique

---

### 2.8 `developers`

Geothermal development companies.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique developer identifier |
| `name` | `string(255)` | NOT NULL | Company name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `string(100)` | NULLABLE | Company type (SOE, private, JV, etc.) |
| `description` | `text` | NULLABLE | Company description |
| `website` | `string(255)` | NULLABLE | Company website |
| `logo_path` | `string(500)` | NULLABLE | Path to logo file |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique)

---

### 2.9 `operators`

Geothermal operating companies.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique operator identifier |
| `name` | `string(255)` | NOT NULL | Company name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `string(100)` | NULLABLE | Company type |
| `description` | `text` | NULLABLE | Company description |
| `website` | `string(255)` | NULLABLE | Company website |
| `logo_path` | `string(500)` | NULLABLE | Path to logo file |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique)

---

### 2.10 `geothermal_manifestations`

Surface manifestations of geothermal activity.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique manifestation identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NOT NULL | Parent WKP |
| `field_id` | `bigint` | FK → `geothermal_fields.id`, NULLABLE | Parent field (if assigned) |
| `name` | `string(255)` | NOT NULL | Manifestation name |
| `type` | `enum` | NOT NULL | `hot_spring`, `fumarole`, `mud_pool`, `altered_ground`, `steaming_ground`, `geyser`, `other` |
| `latitude` | `decimal(10,7)` | NULLABLE | Manifestation latitude |
| `longitude` | `decimal(11,7)` | NULLABLE | Manifestation longitude |
| `geometry` | `geometry(point)` | NULLABLE | Point geometry (SRID 4326) |
| `temperature_c` | `decimal(6,2)` | NULLABLE | Surface temperature (°C) |
| `ph` | `decimal(4,2)` | NULLABLE | pH value of fluid |
| `description` | `text` | NULLABLE | Manifestation description |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `wkp_id`, `field_id`, `type`, `geometry` (spatial)

---

### 2.11 `infrastructure`

Infrastructure assets within geothermal areas.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique infrastructure identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NOT NULL | Parent WKP |
| `field_id` | `bigint` | FK → `geothermal_fields.id`, NULLABLE | Parent field (if assigned) |
| `name` | `string(255)` | NOT NULL | Infrastructure name |
| `type` | `string(100)` | NOT NULL | Infrastructure type (road, pipeline, substation, etc.) |
| `latitude` | `decimal(10,7)` | NULLABLE | Infrastructure latitude |
| `longitude` | `decimal(11,7)` | NULLABLE | Infrastructure longitude |
| `geometry` | `geometry` | NULLABLE | Geometry (point, line, or polygon) |
| `status` | `string(50)` | NULLABLE | Current status |
| `description` | `text` | NULLABLE | Infrastructure description |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `wkp_id`, `field_id`, `type`, `geometry` (spatial)

---

### 2.12 `geothermal_projects`

Projects associated with geothermal working areas.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique project identifier |
| `wkp_id` | `bigint` | FK → `wkp.id`, NOT NULL | Parent WKP |
| `name` | `string(255)` | NOT NULL | Project name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `string(100)` | NULLABLE | Project type |
| `status` | `string(50)` | NULLABLE | Project status |
| `start_date` | `date` | NULLABLE | Project start date |
| `end_date` | `date` | NULLABLE | Project end date |
| `budget` | `decimal(15,2)` | NULLABLE | Project budget |
| `description` | `text` | NULLABLE | Project description |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique), `wkp_id`, `status`

---

### 2.13 `research_publications`

Academic papers, reports, theses, and articles.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique publication identifier |
| `title` | `string(500)` | NOT NULL | Publication title |
| `slug` | `string(500)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `enum` | NOT NULL | `paper`, `report`, `thesis`, `article` |
| `abstract` | `text` | NULLABLE | Publication abstract |
| `authors` | `text` | NULLABLE | Author list (comma-separated or JSON) |
| `journal` | `string(255)` | NULLABLE | Journal or publication venue |
| `doi` | `string(255)` | NULLABLE | Digital Object Identifier |
| `publication_date` | `date` | NULLABLE | Date of publication |
| `keywords` | `text` | NULLABLE | Keywords (comma-separated or JSON) |
| `wkp_id` | `bigint` | FK → `wkp.id`, NULLABLE | Associated WKP (if applicable) |
| `file_path` | `string(500)` | NULLABLE | Path to file in storage |
| `access_level` | `string(50)` | NOT NULL, DEFAULT `'public'` | Access restriction level |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique), `type`, `wkp_id`, `publication_date`, `access_level`, `doi`

---

### 2.14 `datasets`

Downloadable datasets and data files.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique dataset identifier |
| `name` | `string(255)` | NOT NULL | Dataset name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `string(100)` | NULLABLE | Dataset type classification |
| `description` | `text` | NULLABLE | Dataset description |
| `wkp_id` | `bigint` | FK → `wkp.id`, NULLABLE | Associated WKP (if applicable) |
| `format` | `string(50)` | NULLABLE | File format (CSV, GeoJSON, Shapefile, etc.) |
| `file_path` | `string(500)` | NULLABLE | Path to file in storage |
| `file_size` | `bigint` | NULLABLE | File size in bytes |
| `metadata` | `json` | NULLABLE | Additional structured metadata |
| `access_level` | `string(50)` | NOT NULL, DEFAULT `'public'` | Access restriction level |
| `version` | `string(20)` | NULLABLE | Dataset version identifier |
| `data_source` | `string(255)` | NULLABLE | Data source reference |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique), `wkp_id`, `type`, `format`, `access_level`

---

### 2.15 `documents`

General documents and files.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique document identifier |
| `name` | `string(255)` | NOT NULL | Document name |
| `slug` | `string(255)` | NOT NULL, UNIQUE | URL-friendly identifier |
| `type` | `string(100)` | NULLABLE | Document type |
| `description` | `text` | NULLABLE | Document description |
| `wkp_id` | `bigint` | FK → `wkp.id`, NULLABLE | Associated WKP (if applicable) |
| `file_path` | `string(500)` | NULLABLE | Path to file in storage |
| `file_size` | `bigint` | NULLABLE | File size in bytes |
| `access_level` | `string(50)` | NOT NULL, DEFAULT `'public'` | Access restriction level |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `slug` (unique), `wkp_id`, `type`, `access_level`

---

### 2.16 `data_sources`

Registered data sources and their provenance information.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique source identifier |
| `name` | `string(255)` | NOT NULL | Data source name |
| `type` | `enum` | NOT NULL | `official`, `research`, `verified`, `estimated`, `conceptual`, `unverified` |
| `organization` | `string(255)` | NULLABLE | Publishing organization |
| `url` | `string(500)` | NULLABLE | Source URL |
| `description` | `text` | NULLABLE | Source description |
| `license` | `string(255)` | NULLABLE | Data license type |
| `created_at` | `timestamp` | NOT NULL | Record creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `type`

---

### 2.17 `audit_logs`

System-wide audit trail for all data modifications.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `bigint` | PK, auto-increment | Unique log identifier |
| `user_id` | `bigint` | FK → `users.id`, NULLABLE | Acting user (null for system) |
| `action` | `string(50)` | NOT NULL | Action type (`created`, `updated`, `deleted`, `restored`, `published`, etc.) |
| `auditable_type` | `string(255)` | NOT NULL | Model class name (polymorphic) |
| `auditable_id` | `bigint` | NOT NULL | Model instance ID (polymorphic) |
| `old_values` | `json` | NULLABLE | Previous attribute values |
| `new_values` | `json` | NULLABLE | New attribute values |
| `ip_address` | `string(45)` | NULLABLE | Client IP address |
| `user_agent` | `string(500)` | NULLABLE | Client user agent string |
| `created_at` | `timestamp` | NOT NULL | Log creation time |
| `updated_at` | `timestamp` | NOT NULL | Last update time |

**Indexes:** `user_id`, (`auditable_type`, `auditable_id`), `action`, `created_at`

---

## 3. Relationship Summary

### WKP (Central Entity)

```mermaid
graph TD
    WKP["wkp"]

    WKP -->|hasMany| F["geothermal_fields"]
    WKP -->|hasMany| W["geothermal_wells"]
    WKP -->|hasMany| PP["power_plants"]
    WKP -->|hasMany| M["geothermal_manifestations"]
    WKP -->|hasMany| I["infrastructure"]
    WKP -->|hasMany| PR["geothermal_projects"]
    WKP -->|hasMany| RP["research_publications"]
    WKP -->|hasMany| DS["datasets"]
    WKP -->|hasMany| DOC["documents"]

    WKP -->|belongsTo| DEV["developers"]
    WKP -->|belongsTo| OPS["operators"]

    F -->|hasMany| W
    F -->|hasMany| M
    F -->|hasMany| I

    PP -->|hasMany| U["power_plant_units"]
    PP -->|belongsTo| DEV
    PP -->|belongsTo| OPS
```

### Relationship Table

| Model | Relationship | Related Model | Foreign Key |
|---|---|---|---|
| `User` | belongsTo | `Organization` | `organization_id` |
| `Organization` | hasMany | `User` | `organization_id` |
| `Wkp` | belongsTo | `Developer` | `developer_id` |
| `Wkp` | belongsTo | `Operator` | `operator_id` |
| `Wkp` | hasMany | `GeothermalField` | `wkp_id` |
| `Wkp` | hasMany | `GeothermalWell` | `wkp_id` |
| `Wkp` | hasMany | `PowerPlant` | `wkp_id` |
| `Wkp` | hasMany | `GeothermalManifestation` | `wkp_id` |
| `Wkp` | hasMany | `Infrastructure` | `wkp_id` |
| `Wkp` | hasMany | `GeothermalProject` | `wkp_id` |
| `Wkp` | hasMany | `ResearchPublication` | `wkp_id` |
| `Wkp` | hasMany | `Dataset` | `wkp_id` |
| `Wkp` | hasMany | `Document` | `wkp_id` |
| `GeothermalField` | belongsTo | `Wkp` | `wkp_id` |
| `GeothermalField` | hasMany | `GeothermalWell` | `field_id` |
| `GeothermalField` | hasMany | `GeothermalManifestation` | `field_id` |
| `GeothermalField` | hasMany | `Infrastructure` | `field_id` |
| `GeothermalWell` | belongsTo | `Wkp` | `wkp_id` |
| `GeothermalWell` | belongsTo | `GeothermalField` | `field_id` |
| `PowerPlant` | belongsTo | `Wkp` | `wkp_id` |
| `PowerPlant` | belongsTo | `Developer` | `developer_id` |
| `PowerPlant` | belongsTo | `Operator` | `operator_id` |
| `PowerPlant` | hasMany | `PowerPlantUnit` | `power_plant_id` |
| `PowerPlantUnit` | belongsTo | `PowerPlant` | `power_plant_id` |
| `GeothermalManifestation` | belongsTo | `Wkp` | `wkp_id` |
| `GeothermalManifestation` | belongsTo | `GeothermalField` | `field_id` |
| `Infrastructure` | belongsTo | `Wkp` | `wkp_id` |
| `Infrastructure` | belongsTo | `GeothermalField` | `field_id` |
| `GeothermalProject` | belongsTo | `Wkp` | `wkp_id` |
| `ResearchPublication` | belongsTo (optional) | `Wkp` | `wkp_id` |
| `Dataset` | belongsTo (optional) | `Wkp` | `wkp_id` |
| `Document` | belongsTo (optional) | `Wkp` | `wkp_id` |
| `AuditLog` | belongsTo | `User` | `user_id` |
| `AuditLog` | morphTo | *(any model)* | `auditable_type` + `auditable_id` |

---

## 4. Enums Reference

### `DevelopmentStatus` (WKP)

```php
enum DevelopmentStatus: string
{
    case Identification = 'identification';
    case PreliminarySurvey = 'preliminary_survey';
    case Exploration = 'exploration';
    case FeasibilityStudy = 'feasibility_study';
    case Development = 'development';
    case Construction = 'construction';
    case Operation = 'operation';
    case Inactive = 'inactive';
    case Unverified = 'unverified';
}
```

### `WellType`

```php
enum WellType: string
{
    case Exploration = 'exploration';
    case Delineation = 'delineation';
    case Production = 'production';
    case Injection = 'injection';
    case Monitoring = 'monitoring';
}
```

### `PowerPlantStatus`

```php
enum PowerPlantStatus: string
{
    case Planning = 'planning';
    case Construction = 'construction';
    case Operational = 'operational';
    case Decommissioned = 'decommissioned';
}
```

### `ManifestationType`

```php
enum ManifestationType: string
{
    case HotSpring = 'hot_spring';
    case Fumarole = 'fumarole';
    case MudPool = 'mud_pool';
    case AlteredGround = 'altered_ground';
    case SteamingGround = 'steaming_ground';
    case Geyser = 'geyser';
    case Other = 'other';
}
```

### `OrganizationType`

```php
enum OrganizationType: string
{
    case Government = 'government';
    case Private = 'private';
    case Academic = 'academic';
    case Ngo = 'ngo';
    case Institute = 'institute';
}
```

### `UserRole`

```php
enum UserRole: string
{
    case Admin = 'admin';
    case Researcher = 'researcher';
    case Partner = 'partner';
    case User = 'user';
}
```

### `DataSourceType`

```php
enum DataSourceType: string
{
    case Official = 'official';
    case Research = 'research';
    case Verified = 'verified';
    case Estimated = 'estimated';
    case Conceptual = 'conceptual';
    case Unverified = 'unverified';
}
```

### `PublicationType`

```php
enum PublicationType: string
{
    case Paper = 'paper';
    case Report = 'report';
    case Thesis = 'thesis';
    case Article = 'article';
}
```

---

## 5. Migration Order

Migrations should be created and run in this order to respect foreign key dependencies:

1. `users` (modify default Laravel migration to add `role`, `organization_id`)
2. `organizations`
3. `developers`
4. `operators`
5. `data_sources`
6. `wkp`
7. `geothermal_fields`
8. `geothermal_wells`
9. `power_plants`
10. `power_plant_units`
11. `geothermal_manifestations`
12. `infrastructure`
13. `geothermal_projects`
14. `research_publications`
15. `datasets`
16. `documents`
17. `audit_logs`

> [!NOTE]
> The `organizations` table should be created before modifying `users` to add the `organization_id` foreign key. In practice, the `users` base migration runs first (Laravel default), then `organizations` is created, then a separate migration adds the `organization_id` column to `users`.

---

## 6. Spatial Considerations

### Coordinate Reference System

All geometry columns use **SRID 4326** (WGS84 geographic coordinates), the standard for GPS and web mapping.

### SQLite Development

For local development with SQLite, spatial columns are stored as **TEXT** containing WKT (Well-Known Text) or GeoJSON strings. Spatial indexing and spatial functions are not available — use latitude/longitude columns for basic proximity queries.

### PostgreSQL + PostGIS Production

In production, geometry columns use native PostGIS types with spatial indexes (GiST) for efficient spatial queries:

```sql
-- Example spatial queries
SELECT * FROM wkp WHERE ST_Within(geometry, ST_MakeEnvelope(105, -8, 115, -6, 4326));
SELECT * FROM wkp WHERE ST_DWithin(geometry::geography, ST_Point(110, -7)::geography, 50000);
```
