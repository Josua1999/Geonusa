export type UserRole = 'admin' | 'researcher' | 'partner' | 'user'

export type DevelopmentStatus =
  | 'identification'
  | 'preliminary_survey'
  | 'exploration'
  | 'feasibility_study'
  | 'development'
  | 'construction'
  | 'operation'
  | 'inactive'
  | 'unverified'

export type VerificationStatus =
  | 'official'
  | 'verified'
  | 'reviewed'
  | 'unverified'
  | 'estimated'
  | 'conceptual'
  | 'restricted'

export type AccessLevel = 'public' | 'registered' | 'researcher' | 'partner' | 'restricted'

export type WellType = 'exploration' | 'delineation' | 'production' | 'injection' | 'monitoring'

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
  organization_id?: number | null
  organization?: Organization | null
  email_verified_at?: string | null
  created_at: string
  updated_at: string
}

export interface Organization {
  id: number
  name: string
  slug: string
  type?: 'government' | 'private' | 'academic' | 'ngo' | 'institute' | null
  description?: string | null
  website?: string | null
  logo_path?: string | null
  contact_email?: string | null
  contact_phone?: string | null
  address?: string | null
  created_at: string
  updated_at: string
}

export interface DataSource {
  id: number
  name: string
  slug: string
  type: VerificationStatus
  organization?: string | null
  url?: string | null
  description?: string | null
  license?: string | null
  created_at: string
  updated_at: string
}

export interface Developer {
  id: number
  name: string
  slug: string
  type?: string | null
  description?: string | null
  website?: string | null
  logo_path?: string | null
  parent_company?: string | null
  established_year?: number | null
}

export interface Operator {
  id: number
  name: string
  slug: string
  type?: string | null
  description?: string | null
  website?: string | null
  logo_path?: string | null
  parent_company?: string | null
}

export interface Wkp {
  id: number
  name: string
  slug: string
  code?: string | null
  province: string
  regency?: string | null
  island?: string | null
  latitude?: number | null
  longitude?: number | null
  geometry?: string | null
  area_km2?: number | null
  development_status: DevelopmentStatus
  project_phase?: string | null
  developer_id?: number | null
  developer?: Developer | null
  operator_id?: number | null
  operator?: Operator | null
  elevation_m?: number | null
  reservoir_type?: string | null
  estimated_potential_mwe?: number | null
  proven_potential_mwe?: number | null
  description?: string | null
  data_source_id?: number | null
  data_source?: DataSource | null
  source_url?: string | null
  source_date?: string | null
  verification_status: VerificationStatus
  verified_by?: number | null
  verified_at?: string | null
  published: boolean
  published_at?: string | null
  created_at: string
  updated_at: string
  fields_count?: number
  wells_count?: number
  manifestations_count?: number
  power_plants_count?: number
  image_url?: string | null
  image_source?: string | null
  image_caption?: string | null
}

export interface GeothermalField {
  id: number
  wkp_id: number
  name: string
  slug: string
  code?: string | null
  latitude?: number | null
  longitude?: number | null
  geometry?: string | null
  area_km2?: number | null
  field_type?: string | null
  status?: string | null
  description?: string | null
}

export interface GeothermalWell {
  id: number
  wkp_id: number
  field_id?: number | null
  name: string
  code?: string | null
  well_type: WellType
  latitude?: number | null
  longitude?: number | null
  geometry?: string | null
  depth_m?: number | null
  status?: string | null
  spud_date?: string | null
  completion_date?: string | null
  temperature_c?: number | null
  pressure_bar?: number | null
  flow_rate_tph?: number | null
  description?: string | null
}

export interface PowerPlant {
  id: number
  wkp_id?: number | null
  name: string
  slug: string
  code?: string | null
  latitude?: number | null
  longitude?: number | null
  geometry?: string | null
  installed_capacity_mw?: number | null
  type?: string | null
  status: 'planning' | 'construction' | 'operational' | 'decommissioned'
  commercial_operation_date?: string | null
  developer_id?: number | null
  operator_id?: number | null
  description?: string | null
}

export interface Dataset {
  id: number
  name: string
  slug: string
  type: string
  description?: string | null
  wkp_id?: number | null
  wkp?: Wkp | null
  format?: string | null
  file_path?: string | null
  file_size_bytes?: number | null
  metadata?: Record<string, any> | null
  access_level: AccessLevel
  version?: string | null
  download_count: number
  created_at: string
}

export interface ResearchPublication {
  id: number
  title: string
  slug: string
  type: string
  abstract?: string | null
  authors?: string[] | null
  journal?: string | null
  publisher?: string | null
  doi?: string | null
  publication_date?: string | null
  keywords?: string[] | null
  wkp_id?: number | null
  wkp?: Wkp | null
  file_path?: string | null
  external_url?: string | null
  access_level: AccessLevel
  citation_count: number
  created_at: string
}

export interface SharedProps {
  [key: string]: unknown
  auth: {
    user: User | null
  }
  app: {
    name: string
  }
  flash: {
    success?: string | null
    error?: string | null
  }
}

