# GEONUSA Data Governance

> Data quality, provenance, access control, and governance standards for the GEONUSA Geothermal Intelligence Platform.

---

## 1. Purpose

This document defines the data governance framework for GEONUSA, ensuring that all geothermal data displayed on the platform is:

- **Traceable** — Every data point has a documented source
- **Verifiable** — Data quality status is transparent
- **Accurate** — Validation processes prevent errors
- **Secure** — Access is controlled based on sensitivity
- **Auditable** — All changes are logged and reversible

---

## 2. Data Provenance Requirements

Every data record in the platform must maintain provenance metadata. Provenance is the documented history of a data point's origin, transformations, and verification status.

### 2.1 Required Provenance Fields

| Field | Type | Required | Description |
|---|---|---|---|
| `data_source` | string | ✅ Yes | Primary source name or reference |
| `source_url` | URL | Recommended | Direct link to source document/page |
| `source_owner` | string | Recommended | Organization that published the source |
| `publication_date` | date | Recommended | When the source was published |
| `collection_date` | date | Optional | When the data was originally collected/measured |
| `update_date` | date | Auto | When the record was last updated in GEONUSA |
| `collection_method` | string | Optional | How data was collected (survey, remote sensing, lab, etc.) |
| `verification_status` | enum | ✅ Yes | Current verification state (see §3) |
| `accuracy_notes` | text | Optional | Notes on data accuracy or limitations |
| `license` | string | Recommended | Data license or usage rights |
| `access_level` | enum | ✅ Yes | Who can access this data (see §4) |
| `version` | string | Optional | Data version identifier |

### 2.2 Provenance Tracking

```mermaid
stateDiagram-v2
    [*] --> Submitted: Data Entry / Import
    Submitted --> UnderReview: Assigned for review
    UnderReview --> Verified: Passes review
    UnderReview --> Rejected: Fails review
    Rejected --> Submitted: Corrected & resubmitted
    Verified --> Published: Approved for public
    Published --> Updated: New data received
    Updated --> UnderReview: Re-review required
    Verified --> Archived: Superseded
    Published --> Archived: Superseded
```

### 2.3 Source Citation Format

All data sources should be cited in a consistent format:

```
[Source Name], [Organization], [Publication Date]
URL: [source_url]
License: [license_type]
```

Example:
```
Potensi Panas Bumi Indonesia, Kementerian ESDM, 2023
URL: https://ebtke.esdm.go.id/...
License: Government Public Data
```

---

## 3. Data Quality Statuses

Every data record is assigned a quality status indicating its reliability. The status badge is displayed alongside the data on the platform.

### 3.1 Status Definitions

| Status | Badge | Description | Criteria |
|---|---|---|---|
| **Official** | 🟢 `official` | Government or authoritative source data | Published by ESDM, PLN, or recognized authority; directly cited |
| **Verified** | 🔵 `verified` | Independently verified data | Cross-referenced with multiple sources; reviewed by verified researcher |
| **Reviewed** | 🟣 `reviewed` | Reviewed but not independently verified | Reviewed by platform team; source checked but not cross-referenced |
| **Unverified** | 🟡 `unverified` | Source exists but not yet reviewed | Source provided but accuracy not confirmed |
| **Estimated** | 🟠 `estimated` | Calculated or estimated value | Derived from models, extrapolation, or estimation methods |
| **Conceptual** | ⚪ `conceptual` | Theoretical or exploratory data | Based on conceptual models; not measured or confirmed |
| **Restricted** | 🔴 `restricted` | Access-restricted data | Confidential or commercially sensitive; limited distribution |

### 3.2 Quality Status Transitions

```mermaid
flowchart LR
    U["Unverified"] --> R["Reviewed"]
    R --> V["Verified"]
    V --> O["Official"]
    E["Estimated"] --> R
    C["Conceptual"] --> E
    C --> U
```

> [!IMPORTANT]
> Data should never be promoted from **Unverified** directly to **Official**. It must pass through **Reviewed** and **Verified** stages first.

### 3.3 Display Rules

- Quality status badges are **always visible** next to data values
- Tooltips explain what each status means
- Users can filter by quality status in data explorers
- Lower-quality data may be visually de-emphasized (reduced opacity, smaller text)

---

## 4. Access Levels

Data access is controlled through a tiered system that determines who can view, download, and use data.

### 4.1 Access Level Definitions

| Level | Code | Description | Who Can Access |
|---|---|---|---|
| **Public** | `public` | Freely available to all visitors | Anyone (no login required) |
| **Registered User** | `registered` | Requires a GEONUSA account | Any logged-in user |
| **Researcher** | `researcher` | Research-grade data for verified researchers | Users with `researcher` role |
| **Partner** | `partner` | Partnership data shared under agreement | Users with `partner` role |
| **Restricted** | `restricted` | Confidential data with strict access | Admins only, or explicitly granted |

### 4.2 Access Control Matrix

| Data Type | Default Level | Override Allowed |
|---|---|---|
| WKP basic info (name, location, status) | Public | No — always public |
| WKP detailed data | Public | Yes — per record |
| Well measurement data | Registered | Yes — per record |
| Power plant capacity | Public | No — always public |
| Research publications (metadata) | Public | No — always public |
| Research publications (full text/PDF) | Varies | Yes — per record |
| Datasets | Registered | Yes — per record |
| Raw geospatial data | Researcher | Yes — per record |
| Commercial/confidential data | Restricted | No — always restricted |

### 4.3 Access Enforcement

```mermaid
flowchart TD
    REQ["User requests data"]
    AUTH{"Authenticated?"}
    LEVEL{"Access level check"}
    GRANT["Return data"]
    DENY["Return 403"]
    LOGIN["Redirect to login"]

    REQ --> AUTH
    AUTH -->|No| LEVEL
    AUTH -->|Yes| LEVEL
    LEVEL -->|"Public"| GRANT
    LEVEL -->|"Registered & not logged in"| LOGIN
    LEVEL -->|"User role >= required"| GRANT
    LEVEL -->|"User role < required"| DENY
```

Access is enforced at three layers:

1. **Policy Layer** — Laravel Policies check user role against data access level
2. **Query Scope** — Eloquent global scopes filter data by user access
3. **API Layer** — API resources conditionally include/exclude restricted fields

---

## 5. Data Validation Workflow

### 5.1 Input Validation

All data entering the platform is validated at multiple levels:

| Level | Tool | Validation |
|---|---|---|
| **Client** | Vue 3 form validation | Required fields, format checks, range limits |
| **Server** | Laravel Form Requests | Type checking, enum validation, relationship existence |
| **Database** | Migration constraints | NOT NULL, UNIQUE, CHECK, FK constraints |
| **Business Logic** | Service/Action classes | Cross-field validation, domain rules |

### 5.2 Validation Rules by Entity

#### WKP Validation

| Field | Rules |
|---|---|
| `name` | Required, string, max 255, unique |
| `slug` | Required, string, max 255, unique, alpha-dash |
| `province` | Required, string, must be valid Indonesian province |
| `latitude` | Nullable, numeric, between -11 and 6 (Indonesia bounds) |
| `longitude` | Nullable, numeric, between 95 and 141 (Indonesia bounds) |
| `estimated_potential_mwe` | Nullable, numeric, min 0, max 10000 |
| `development_status` | Required, valid enum value |
| `data_source` | Required, string |
| `geometry` | Nullable, valid GeoJSON polygon |

#### Coordinate Validation

All coordinates must fall within Indonesia's bounding box:

- **Latitude**: -11.0° to 6.0°
- **Longitude**: 95.0° to 141.0°

Coordinates outside this range are rejected with a validation error.

### 5.3 Import Validation

Bulk data imports (CSV/JSON) follow an extended validation pipeline:

```mermaid
flowchart LR
    UPLOAD["File Upload"]
    PARSE["Parse & Validate Format"]
    SCHEMA["Schema Validation"]
    DEDUP["Duplicate Detection"]
    PREVIEW["Preview Changes"]
    APPROVE["Admin Approval"]
    IMPORT["Import to Database"]
    LOG["Audit Log"]

    UPLOAD --> PARSE --> SCHEMA --> DEDUP --> PREVIEW --> APPROVE --> IMPORT --> LOG
```

---

## 6. Geospatial Data Standards

### 6.1 Coordinate Reference System (CRS)

| Requirement | Standard |
|---|---|
| **Storage CRS** | EPSG:4326 (WGS 84) — latitude/longitude |
| **Display CRS** | EPSG:4326 (Web Mercator used only for tile rendering) |
| **Precision** | 7 decimal places (≈ 1.1 cm accuracy) |
| **Format** | Decimal degrees (not DMS) |

### 6.2 Geometry Validation

All geometry data must meet these requirements:

| Rule | Description |
|---|---|
| **Valid geometry** | Must pass ST_IsValid (no self-intersections, proper winding) |
| **Correct SRID** | Must be SRID 4326 |
| **Within bounds** | Must fall within Indonesia's maritime boundaries |
| **Reasonable size** | WKP polygons: 0.1–5000 km²; alerts for outliers |
| **Topology** | Polygons must be closed rings; no duplicate vertices |

### 6.3 Source Tracking for Geometry

Geometry data requires additional source metadata:

| Field | Description |
|---|---|
| `geometry_source` | Origin of geometry data (survey, digitized, official boundary, etc.) |
| `geometry_accuracy` | Estimated accuracy (high/medium/low/unknown) |
| `geometry_date` | When the geometry was created/surveyed |
| `geometry_method` | How geometry was created (GPS, satellite, manual, etc.) |

---

## 7. WKP Polygon Data Rules

> [!CAUTION]
> WKP boundary polygons are high-sensitivity data. Incorrect boundaries can misrepresent legal concession areas and cause legal or reputational issues.

### 7.1 Mandatory Rules

1. **No fabricated boundaries** — Never create WKP polygon boundaries from estimation, approximation, or "best guess." If no authoritative boundary exists, the WKP record must use a point geometry (centroid) only.

2. **Must have source** — Every WKP polygon must have:
   - `data_source` identifying the authoritative source
   - `source_url` linking to the source document (when available)
   - `geometry_source` describing how the polygon was obtained

3. **Validation status required** — Every polygon must be tagged with its validation status:
   - `official` — From government decree or official map
   - `verified` — Cross-referenced with multiple sources
   - `approximate` — Known to be approximate; displayed with dashed border
   - `pending` — Awaiting verification; not displayed on public atlas

4. **No display of unverified polygons** — Polygons with `pending` status are hidden from the public atlas. They are visible only in the admin panel for review purposes.

### 7.2 Visual Treatment by Validation

| Status | Border | Fill | Label |
|---|---|---|---|
| Official | Solid, 2px | 30% opacity | Normal |
| Verified | Solid, 1.5px | 20% opacity | Normal |
| Approximate | Dashed, 1.5px | 10% opacity | + "Approximate" tag |
| Pending | Dotted, 1px (admin only) | 5% opacity | + "Pending" tag |

---

## 8. Research & Publication Rules

### 8.1 Copyright Compliance

> [!WARNING]
> GEONUSA must not host copyrighted research publications without proper authorization.

| Rule | Description |
|---|---|
| **No unauthorized PDFs** | Do not upload full-text PDFs unless explicitly licensed or open access |
| **Metadata is free** | Title, authors, abstract, DOI, and keywords are always allowed |
| **Link to source** | Always link to the original publication (DOI, publisher URL) |
| **Open Access** | Only host full-text for verified open-access publications |
| **Institutional copies** | Partner institutions may share publications under agreement |
| **User uploads** | Users uploading their own publications must confirm authorship |

### 8.2 Citation Requirements

All research publications displayed on the platform must include:

- Title (required)
- Authors (required)
- Publication year/date (required)
- DOI or source URL (at least one required)
- Journal/venue name (recommended)
- Abstract (recommended)

### 8.3 Dataset Licensing

Datasets available for download must specify their license:

| License Type | Description | Download |
|---|---|---|
| **Open Data** | Freely available, any use | ✅ Anyone |
| **Attribution Required** | Free with citation | ✅ With terms |
| **Non-Commercial** | Free for non-commercial use | ✅ With terms |
| **Restricted** | Permission required | ❌ Request access |
| **Confidential** | Not available for download | ❌ View metadata only |

---

## 9. Audit Logging Requirements

### 9.1 What Gets Logged

Every data modification is recorded in the `audit_logs` table:

| Event | Logged Details |
|---|---|
| **Create** | All new field values |
| **Update** | Old values → New values (diff) |
| **Delete** | All field values at time of deletion |
| **Restore** | Record restored from soft delete |
| **Publish** | Record made public |
| **Unpublish** | Record removed from public |
| **Access Change** | Access level modification |
| **Verification** | Status change with verifier identity |
| **Import** | Bulk import records with source file reference |
| **Export** | Data export with user and scope |

### 9.2 Audit Record Structure

```json
{
  "id": 1,
  "user_id": 5,
  "action": "updated",
  "auditable_type": "App\\Models\\Wkp",
  "auditable_id": 42,
  "old_values": {
    "estimated_potential_mwe": 100,
    "development_status": "exploration"
  },
  "new_values": {
    "estimated_potential_mwe": 150,
    "development_status": "feasibility_study"
  },
  "ip_address": "203.0.113.42",
  "user_agent": "Mozilla/5.0 ...",
  "created_at": "2024-01-15T10:30:00Z"
}
```

### 9.3 Audit Retention

| Data Type | Retention Period |
|---|---|
| User actions | Indefinite |
| Data modifications | Indefinite |
| Login/auth events | 2 years |
| API access logs | 1 year |
| System events | 6 months |

### 9.4 Audit Access

- **Admins** — Full access to all audit logs
- **Researchers** — View audit trail for their own submissions
- **Users** — View audit trail for their own account changes
- **Public** — No access to audit logs

---

## 10. Data Versioning

### 10.1 Record-Level Versioning

Critical data entities support version tracking through the audit log system. The audit trail serves as a version history, allowing reconstruction of any record's state at any point in time.

### 10.2 Version Tracking Strategy

| Approach | Implementation |
|---|---|
| **Audit-based** | Reconstruct past states from audit log diffs (default) |
| **Snapshot-based** | Periodic full snapshots for critical entities (future) |
| **Dataset versioning** | Explicit version field on datasets with version history |

### 10.3 Immutable Fields

Certain fields, once set and verified, should not be modified without explicit admin approval:

| Entity | Immutable Fields (after verification) |
|---|---|
| WKP | `code`, `geometry` (official boundaries) |
| Power Plant | `commercial_operation_date`, `code` |
| Well | `code`, `spud_date`, `completion_date` |
| Research | `doi`, `authors`, `publication_date` |

Changes to immutable fields require:
1. Admin-level role
2. Documented reason in audit log
3. Re-verification of affected record

---

## 11. Data Quality Monitoring

### 11.1 Quality Metrics

The platform tracks the following quality metrics:

| Metric | Description | Target |
|---|---|---|
| **Completeness** | Percentage of required fields populated | > 90% |
| **Source coverage** | Percentage of records with valid data source | 100% |
| **Verification rate** | Percentage of records verified or above | > 70% |
| **Freshness** | Average age of source data | < 2 years |
| **Geometry coverage** | Percentage of spatial entities with geometry | > 80% |

### 11.2 Quality Dashboard (Admin)

The admin dashboard includes a data quality section showing:

- Records by verification status (pie chart)
- Completeness scores by entity type
- Records missing critical fields
- Stale data alerts (source older than threshold)
- Recent verification activity

---

## 12. Data Governance Roles

| Role | Responsibilities |
|---|---|
| **Platform Admin** | Overall data governance, policy enforcement, user management |
| **Data Curator** | Review submitted data, verify sources, manage quality status |
| **Researcher** | Submit data with sources, request access to restricted data |
| **Partner** | Share data under agreement, access partner-level data |
| **Public User** | View public data, report errors or inconsistencies |

---

## 13. Compliance & Standards

### 13.1 Applicable Standards

| Standard | Application |
|---|---|
| **ISO 19115** | Geospatial metadata (reference for metadata structure) |
| **OGC Standards** | GeoJSON, WMS/WFS (for future service endpoints) |
| **Indonesian SNI** | National standards for geothermal data (where applicable) |
| **FAIR Principles** | Findable, Accessible, Interoperable, Reusable data |

### 13.2 Data Protection

| Requirement | Implementation |
|---|---|
| Personal data | Minimal collection, no public display of user PII |
| Commercial data | Separate access level, encrypted at rest (future) |
| Government data | Respect classification levels from source agencies |
| Research data | Honor embargo periods and author preferences |

---

## 14. Incident Response

### 14.1 Data Quality Incidents

| Severity | Description | Response Time |
|---|---|---|
| **Critical** | Incorrect WKP boundaries displayed publicly | 1 hour — hide record, investigate |
| **High** | Wrong capacity/status data for operational plant | 4 hours — correct or flag |
| **Medium** | Missing source attribution | 24 hours — add source or flag |
| **Low** | Minor metadata inconsistency | 1 week — correct in next review |

### 14.2 Error Reporting

Users can report data errors through:
- "Report Error" button on every data record
- Contact form for general issues
- Email notification to data curators

All reported errors are tracked and resolved through the admin panel.
