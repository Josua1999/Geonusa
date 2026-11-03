# GEONUSA Design System

> Visual language and component guidelines for the GEONUSA Geothermal Intelligence Platform.

---

## 1. Brand Identity

### Design Philosophy

GEONUSA's visual identity reflects the intersection of **science**, **nature**, and **technology**. The design system is built on these principles:

| Principle | Description |
|---|---|
| **Modern** | Clean layouts, generous whitespace, contemporary patterns |
| **Scientific** | Data-driven, precise, technically credible |
| **Fresh** | Vibrant green accents inspired by Indonesia's natural landscape |
| **Professional** | Premium feel that builds trust with institutional stakeholders |
| **Credible** | No embellishments — every visual element serves a purpose |

### Brand Voice

- **Authoritative** — We present verified, sourced data
- **Accessible** — Complex geothermal concepts made understandable
- **Precise** — Numbers, units, and sources are always clear
- **Neutral** — Objective presentation without commercial bias

---

## 2. Color Palette

### Primary Colors

```
┌─────────────────────────────────────────────────────────┐
│  Deep Forest    Forest Green   Emerald        Fresh Green│
│  #004D31        #0B1712        #11D876        #21C284   │
│  ████████       ████████       ████████       ████████  │
│  Primary Dark   Darkest BG     Primary        Secondary │
│  CTAs, headers  Dark sections  Highlights     Links     │
└─────────────────────────────────────────────────────────┘
```

### Neutral Colors

```
┌─────────────────────────────────────────────────────────┐
│  Soft Green     Background     White          Border    │
│  #E9F3EC        #F7F9F7        #FFFFFF        #E4EAE5  │
│  ████████       ████████       ████████       ████████  │
│  Subtle BGs     Page BG        Cards/panels   Dividers  │
└─────────────────────────────────────────────────────────┘
```

### Text Colors

```
┌─────────────────────────────────────────────────────────┐
│  Text Primary   Text Secondary                          │
│  #17211B        #69756D                                 │
│  ████████       ████████                                │
│  Headings/body  Captions/meta                           │
└─────────────────────────────────────────────────────────┘
```

### Semantic Colors

| Role | Color | Hex | Usage |
|---|---|---|---|
| Success | Green | `#21C284` | Positive states, operational status |
| Warning | Amber | `#F59E0B` | Warnings, attention needed |
| Error | Red | `#EF4444` | Errors, critical issues, destructive actions |
| Info | Blue | `#3B82F6` | Informational notices |
| Neutral | Gray | `#6B7280` | Inactive, disabled, placeholder |

### Color Usage Rules

> [!IMPORTANT]
> - Use **Deep Forest (#004D31)** for primary CTAs, headers, and navigation backgrounds
> - Use **Emerald (#11D876)** sparingly — only for highlights, active states, and key data points
> - Use **Fresh Green (#21C284)** for links, secondary actions, and success states
> - **Never** use Emerald or Fresh Green for large background areas — they are accent colors
> - Maintain minimum WCAG AA contrast ratios for all text/background combinations

---

## 3. Typography

### Font Family

**Inter** — A modern, highly legible sans-serif typeface designed for screen readability.

```css
font-family: 'Inter', system-ui, -apple-system, sans-serif;
```

### Type Scale

| Name | Size | Line Height | Weight | Usage |
|---|---|---|---|---|
| `text-4xl` | 36px / 2.25rem | 40px / 2.5rem | 800 (ExtraBold) | Hero headings |
| `text-3xl` | 30px / 1.875rem | 36px / 2.25rem | 700 (Bold) | Page titles |
| `text-2xl` | 24px / 1.5rem | 32px / 2rem | 700 (Bold) | Section headings |
| `text-xl` | 20px / 1.25rem | 28px / 1.75rem | 600 (SemiBold) | Card titles, sub-sections |
| `text-lg` | 18px / 1.125rem | 28px / 1.75rem | 600 (SemiBold) | Lead paragraphs |
| `text-base` | 16px / 1rem | 24px / 1.5rem | 400 (Regular) | Body text |
| `text-sm` | 14px / 0.875rem | 20px / 1.25rem | 400 (Regular) | Secondary text, table cells |
| `text-xs` | 12px / 0.75rem | 16px / 1rem | 500 (Medium) | Labels, badges, captions |

### Typography Rules

- **Headings** — Use `font-semibold` or `font-bold`, `text-primary` color
- **Body** — Use `font-normal`, `text-primary` color
- **Secondary text** — Use `font-normal`, `text-secondary` color
- **Data values** — Use `font-mono` (`JetBrains Mono` or `SF Mono`) for numeric data, coordinates, codes
- **Maximum line length** — 75 characters for body text (readability)

---

## 4. Spacing System

### Base Grid

All spacing uses a **4px base grid**. Use Tailwind's spacing scale:

| Token | Value | Usage |
|---|---|---|
| `space-0.5` | 2px | Micro gaps (icon-label) |
| `space-1` | 4px | Tight spacing |
| `space-2` | 8px | Small gaps between related items |
| `space-3` | 12px | Default inner padding |
| `space-4` | 16px | Standard padding, gaps |
| `space-5` | 20px | Medium spacing |
| `space-6` | 24px | Section inner padding |
| `space-8` | 32px | Section spacing |
| `space-10` | 40px | Large section gaps |
| `space-12` | 48px | Page section dividers |
| `space-16` | 64px | Major layout sections |
| `space-20` | 80px | Hero / page-level spacing |

### Spacing Rules

- **Card padding**: `p-4` (16px) for compact cards, `p-6` (24px) for detail cards
- **Section gaps**: `gap-6` (24px) between cards in a grid
- **Page margins**: `px-4` mobile, `px-6` tablet, `px-8` desktop
- **Content max-width**: `max-w-7xl` (1280px) for page content

---

## 5. Border & Radius

| Token | Value | Usage |
|---|---|---|
| `rounded-sm` | 4px | Badges, small elements |
| `rounded` | 6px | Inputs, buttons |
| `rounded-lg` | 8px | Cards, panels |
| `rounded-xl` | 12px | Modal dialogs, featured cards |
| `rounded-full` | 9999px | Avatars, pills, circular buttons |

### Border Styles

- **Default border**: `border border-[#E4EAE5]` — 1px solid border color
- **Subtle dividers**: `divide-y divide-[#E4EAE5]` — between list items
- **Focus rings**: `ring-2 ring-[#21C284] ring-offset-2` — keyboard focus indicator

---

## 6. Shadow System

| Level | Tailwind Class | Usage |
|---|---|---|
| None | `shadow-none` | Flat elements, bordered cards |
| Subtle | `shadow-sm` | Elevated cards, dropdowns |
| Default | `shadow` | Modals, floating panels |
| Medium | `shadow-md` | Active map controls, tooltips |
| Large | `shadow-lg` | Dialogs, command palettes |

> [!TIP]
> Prefer **bordered cards** (`shadow-none` with `border`) for most data-display components. Reserve shadows for floating/overlay elements like modals, dropdowns, and map controls.

---

## 7. Component Inventory

### 7.1 Buttons

| Variant | Style | Usage |
|---|---|---|
| **Primary** | `bg-[#004D31] text-white` | Primary actions (Save, Create, Submit) |
| **Secondary** | `bg-white border border-[#E4EAE5] text-[#17211B]` | Secondary actions (Cancel, Back) |
| **Ghost** | `bg-transparent text-[#17211B] hover:bg-[#E9F3EC]` | Tertiary actions, icon buttons |
| **Danger** | `bg-red-600 text-white` | Destructive actions (Delete) |
| **Link** | `text-[#21C284] underline` | Inline text links |

**Sizes:**

| Size | Padding | Font | Height |
|---|---|---|---|
| `sm` | `px-3 py-1.5` | `text-sm` | 32px |
| `md` | `px-4 py-2` | `text-sm` | 36px |
| `lg` | `px-6 py-2.5` | `text-base` | 40px |

### 7.2 Cards

```
┌──────────────────────────────────────┐
│  Card Header (optional)             │
├──────────────────────────────────────┤
│                                      │
│  Card Body                           │
│  Content goes here with p-4 or p-6   │
│                                      │
├──────────────────────────────────────┤
│  Card Footer (optional)             │
└──────────────────────────────────────┘

Style: bg-white border border-[#E4EAE5] rounded-lg
```

**Card Variants:**

| Variant | Description |
|---|---|
| **Default** | White background, border, rounded-lg |
| **Stat** | Compact card for dashboard statistics |
| **WKP** | WKP listing card with status badge, location, capacity |
| **Map Popup** | Floating card for map feature popups |
| **Feature** | Marketing/landing page feature card |

### 7.3 Form Inputs

| Element | Style |
|---|---|
| **Text Input** | `border border-[#E4EAE5] rounded bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-[#21C284]` |
| **Select** | Same as Text Input with dropdown indicator |
| **Textarea** | Same as Text Input, minimum 3 rows |
| **Checkbox** | `rounded border-[#E4EAE5] text-[#004D31] focus:ring-[#21C284]` |
| **Radio** | `border-[#E4EAE5] text-[#004D31] focus:ring-[#21C284]` |
| **Toggle** | Switch component with `bg-[#21C284]` active state |

**Input States:**

| State | Treatment |
|---|---|
| Default | `border-[#E4EAE5]` |
| Focus | `ring-2 ring-[#21C284] border-[#21C284]` |
| Error | `border-red-500 ring-2 ring-red-200` |
| Disabled | `bg-gray-50 text-gray-400 cursor-not-allowed` |

### 7.4 Badges / Status Tags

| Status | Style |
|---|---|
| **Operational** | `bg-green-100 text-green-800` |
| **Construction** | `bg-blue-100 text-blue-800` |
| **Exploration** | `bg-amber-100 text-amber-800` |
| **Planning** | `bg-purple-100 text-purple-800` |
| **Inactive** | `bg-gray-100 text-gray-800` |
| **Unverified** | `bg-red-100 text-red-800` |

Badge sizing: `px-2 py-0.5 text-xs font-medium rounded-sm`

### 7.5 Tables

```
┌─────────────┬──────────┬────────────┬─────────┐
│ Name     ▲  │ Province │ Status     │ MWe     │ ← Header: bg-[#F7F9F7] text-sm font-medium
├─────────────┼──────────┼────────────┼─────────┤
│ Kamojang    │ Jawa...  │ ●Operation │ 235     │ ← Row: bg-white hover:bg-[#E9F3EC]
├─────────────┼──────────┼────────────┼─────────┤
│ Wayang...   │ Jawa...  │ ●Operation │ 227     │ ← Alternating: optional zebra striping
└─────────────┴──────────┴────────────┴─────────┘
```

- **Header**: `bg-[#F7F9F7] text-xs font-medium text-[#69756D] uppercase tracking-wider`
- **Cells**: `px-4 py-3 text-sm text-[#17211B]`
- **Borders**: `divide-y divide-[#E4EAE5]`
- **Hover**: `hover:bg-[#E9F3EC]`
- **Sortable columns**: Click to sort, show arrow indicator

### 7.6 Map Controls

| Control | Description |
|---|---|
| **Zoom** | `+` / `−` buttons, top-right corner |
| **Layer Toggle** | Floating panel for toggling data layers |
| **Search** | Map search input with autocomplete |
| **Legend** | Collapsible legend panel |
| **Coordinates** | Cursor position display (lat/lng) |
| **Scale Bar** | Dynamic scale indicator |
| **Fullscreen** | Toggle fullscreen map view |

Map control styling:
- `bg-white shadow-md rounded-lg` — floating panels
- `bg-white/90 backdrop-blur-sm` — semi-transparent overlays
- Consistent `p-2` padding for control buttons

### 7.7 Navigation

**Main Navigation (Public Site):**
- Horizontal navbar, `bg-white border-b border-[#E4EAE5]`
- Logo left, nav links center, auth buttons right
- Mobile: hamburger menu → slide-out drawer

**Platform Navigation:**
- Left sidebar, `bg-white border-r border-[#E4EAE5]`, `w-64`
- Collapsible on mobile
- Active item: `bg-[#E9F3EC] text-[#004D31] font-medium`
- Inactive item: `text-[#69756D] hover:text-[#17211B] hover:bg-[#F7F9F7]`

**Admin Navigation:**
- Same sidebar pattern as Platform
- Admin-specific menu items and groupings

### 7.8 Panels

| Type | Description |
|---|---|
| **Detail Panel** | Side panel for WKP/entity details, slides in from right |
| **Filter Panel** | Collapsible panel for search filters |
| **Info Panel** | Map info panel for feature details |
| **Settings Panel** | Form-based settings panel |

---

## 8. Layout Patterns

### 8.1 Public Website Layout

```
┌──────────────────────────────────────────────┐
│  Navbar (fixed top)                          │
├──────────────────────────────────────────────┤
│                                              │
│  Page Content (max-w-7xl mx-auto)            │
│                                              │
├──────────────────────────────────────────────┤
│  Footer                                      │
└──────────────────────────────────────────────┘
```

### 8.2 Atlas Layout (Map-Centric)

```
┌──────────────────────────────────────────────┐
│  Navbar (fixed top, compact)                 │
├────────┬─────────────────────────────────────┤
│        │                                     │
│ Side   │  Full-width Map                     │
│ Panel  │  (MapLibre GL)                      │
│ (320px)│                                     │
│        │  ┌────────┐  ┌──────┐               │
│ Search │  │ Legend  │  │Layers│               │
│ Filter │  └────────┘  └──────┘               │
│ Results│                                     │
│        │              ┌──────────────┐       │
│        │              │ Zoom / Tools │       │
│        │              └──────────────┘       │
├────────┴─────────────────────────────────────┤
```

### 8.3 Admin Dashboard Layout

```
┌──────────────────────────────────────────────┐
│  Admin Navbar (fixed top)                    │
├────────┬─────────────────────────────────────┤
│        │  Breadcrumbs                        │
│ Side   ├─────────────────────────────────────┤
│ Nav    │                                     │
│ (256px)│  Page Content                       │
│        │  (max-w-5xl or full-width tables)   │
│ ━━━━━━ │                                     │
│ Groups │                                     │
│ Items  │                                     │
│        │                                     │
└────────┴─────────────────────────────────────┘
```

---

## 9. Icon System

### Library

**Lucide Icons** — A clean, consistent icon set with 1000+ icons.

```bash
npm install lucide-vue-next
```

### Usage

```vue
<script setup>
import { MapPin, Thermometer, Droplets, Zap } from 'lucide-vue-next'
</script>

<template>
  <MapPin :size="16" class="text-[#69756D]" />
</template>
```

### Icon Sizes

| Context | Size | Class |
|---|---|---|
| Inline with text | 16px | `w-4 h-4` |
| Button icons | 16px–20px | `w-4 h-4` or `w-5 h-5` |
| Navigation | 20px | `w-5 h-5` |
| Feature icons | 24px | `w-6 h-6` |
| Hero / empty states | 48px | `w-12 h-12` |

### Domain-Specific Icons

| Concept | Icon | Notes |
|---|---|---|
| WKP / Location | `MapPin` | Primary location indicator |
| Geothermal Field | `Map` or `Layers` | Area representation |
| Well | `CircleDot` or `Crosshair` | Point feature |
| Power Plant | `Zap` or `Factory` | Energy/power |
| Temperature | `Thermometer` | Temperature data |
| Hot Spring | `Droplets` | Water manifestation |
| Research | `BookOpen` or `FileText` | Publications |
| Dataset | `Database` or `Table` | Data files |
| Capacity (MW) | `Gauge` | Power measurement |
| Elevation | `Mountain` | Topography |
| Province | `MapPinned` | Administrative area |

---

## 10. Dark Mode Considerations

### Map Views

Map-centric views (Atlas) benefit from dark mode to reduce eye strain and improve map contrast:

| Element | Dark Mode Style |
|---|---|
| Map background | Dark map tiles (MapLibre dark style) |
| Side panel | `bg-[#0B1712] text-white` |
| Controls | `bg-[#0B1712]/90 backdrop-blur text-white border-white/10` |
| Cards on map | `bg-[#0B1712]/95 backdrop-blur text-white` |

### Implementation Strategy

- Dark mode is **optional** and **map-view focused** initially
- Use CSS custom properties for theme switching
- Tailwind `dark:` variant with class-based toggling
- Store preference in `localStorage`

> [!NOTE]
> Dark mode is a Phase 2+ feature. The initial build focuses on the light theme. Dark mode should be considered in component architecture (use CSS variables) but not implemented until the core platform is stable.

---

## 11. Responsive Breakpoints

| Breakpoint | Width | Target |
|---|---|---|
| `sm` | 640px | Large phones (landscape) |
| `md` | 768px | Tablets |
| `lg` | 1024px | Small laptops |
| `xl` | 1280px | Desktop |
| `2xl` | 1536px | Large desktop |

### Mobile-First Approach

- Design for mobile first, enhance for larger screens
- Sidebar navigation collapses to hamburger below `lg`
- Tables become card lists on mobile
- Map takes full width on mobile with bottom sheet for details

---

## 12. Design Rules & Prohibitions

### ✅ DO

- Use real data or clearly labeled placeholders (`—` for empty, "Data pending" for missing)
- Use the defined color palette consistently
- Maintain consistent spacing using the 4px grid
- Source all numbers and statistics displayed on the platform
- Use Lucide icons consistently for all iconography
- Follow WCAG 2.1 AA accessibility standards
- Use semantic HTML elements
- Provide loading states for all async operations
- Show empty states with helpful messages

### ❌ DO NOT

- **No stock photos** — Use icons, illustrations, or data visualizations instead
- **No AI-generated images** — All visual content must be intentional and designed
- **No fake/dummy data in production** — All displayed data must be real or clearly marked as sample
- **No decorative gradients** — Keep backgrounds flat and clean
- **No rounded corners > 12px** on cards (except pills/avatars)
- **No more than 2 font weights** on a single component
- **No color outside the defined palette** without design system review
- **No inline styles** — Use Tailwind utility classes exclusively
- **No pixel-based spacing** that doesn't align to the 4px grid
- **No auto-playing animations** — Use subtle transitions only on user interaction

---

## 13. Animation & Transitions

### Transition Defaults

```css
/* Standard transition for interactive elements */
transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1);

/* Tailwind equivalent */
class="transition-all duration-150 ease-in-out"
```

### Transition Contexts

| Context | Duration | Easing |
|---|---|---|
| Hover states | 150ms | ease-in-out |
| Panel open/close | 200ms | ease-out |
| Page transitions (Inertia) | 150ms | ease-in-out |
| Map animations | 300ms | ease-out (MapLibre built-in) |
| Loading spinners | 750ms | linear (infinite) |

---

## 14. Data Visualization

### Chart Colors

For charts and data visualizations, use this ordered palette:

1. `#004D31` — Deep Forest (primary series)
2. `#21C284` — Fresh Green (secondary series)
3. `#11D876` — Emerald (tertiary series)
4. `#3B82F6` — Blue (quaternary)
5. `#F59E0B` — Amber (quinary)
6. `#EF4444` — Red (senary)

### Map Layer Colors

| Layer | Color | Opacity |
|---|---|---|
| WKP boundaries | `#004D31` | 0.3 fill, 1.0 stroke |
| Fields | `#21C284` | 0.3 fill, 1.0 stroke |
| Wells (production) | `#11D876` | 1.0 |
| Wells (exploration) | `#F59E0B` | 1.0 |
| Wells (injection) | `#3B82F6` | 1.0 |
| Power Plants | `#EF4444` | 1.0 |
| Manifestations | `#F97316` | 1.0 |
| Infrastructure | `#6B7280` | 0.8 |
