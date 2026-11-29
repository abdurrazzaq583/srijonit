export enum UserRole {
  OWNER = 'OWNER',
  MANAGER = 'MANAGER',
  AGENT = 'AGENT',
}

export enum LeadStatus {
  NEW = 'NEW',
  CONTACTED = 'CONTACTED',
  QUALIFIED = 'QUALIFIED',
  CONVERTED = 'CONVERTED',
  LOST = 'LOST',
}

export enum LeadScore {
  HOT = 'HOT',
  WARM = 'WARM',
  COLD = 'COLD',
}

export enum PropertyStatus {
  AVAILABLE = 'AVAILABLE',
  SOLD = 'SOLD',
  RESERVED = 'RESERVED',
  RENTED = 'RENTED',
}

export enum CompletionStatus {
  OFF_PLAN = 'OFF_PLAN',
  READY = 'READY',
  UNDER_CONSTRUCTION = 'UNDER_CONSTRUCTION',
}

export enum DealStage {
  NEW_LEAD = 'NEW_LEAD',
  CONTACTED = 'CONTACTED',
  VIEWING = 'VIEWING',
  NEGOTIATION = 'NEGOTIATION',
  BOOKING = 'BOOKING',
  SOLD = 'SOLD',
  LOST = 'LOST',
}

export enum TaskType {
  CALL = 'CALL',
  EMAIL = 'EMAIL',
  WHATSAPP = 'WHATSAPP',
  VIEWING = 'VIEWING',
  MEETING = 'MEETING',
  FOLLOW_UP = 'FOLLOW_UP',
  CONTRACT = 'CONTRACT',
  PAYMENT = 'PAYMENT',
}

export enum TaskStatus {
  PENDING = 'PENDING',
  IN_PROGRESS = 'IN_PROGRESS',
  COMPLETED = 'COMPLETED',
  CANCELLED = 'CANCELLED',
}

export enum TaskPriority {
  LOW = 'LOW',
  MEDIUM = 'MEDIUM',
  HIGH = 'HIGH',
  URGENT = 'URGENT',
}

export enum ClientType {
  BUYER = 'BUYER',
  SELLER = 'SELLER',
  TENANT = 'TENANT',
  LANDLORD = 'LANDLORD',
}

export enum MessageType {
  WHATSAPP = 'WHATSAPP',
  EMAIL = 'EMAIL',
}

export enum MessageStatus {
  SENT = 'SENT',
  DELIVERED = 'DELIVERED',
  READ = 'READ',
  FAILED = 'FAILED',
}

export enum OrganizationPlan {
  STARTER = 'starter',
  PRO = 'pro',
  AGENCY = 'agency',
}

export enum CommissionStatus {
  PENDING = 'PENDING',
  PAID = 'PAID',
  CANCELLED = 'CANCELLED',
}

export interface DashboardStats {
  totalLeads: number
  hotLeads: number
  todayFollowUps: number
  dealsClosing: number
  commissionEarned: number
  totalClients: number
  totalProperties: number
  activeDeals: number
}

export interface LeadSourceData {
  source: string
  count: number
}

export interface MonthlyRevenue {
  month: string
  revenue: number
}

export interface AgentPerformance {
  name: string
  leads: number
  deals: number
  revenue: number
}

export interface AIPropertyMatch {
  propertyId: string
  title: string
  location: string
  price: number
  matchScore: number
  matchReasons: string[]
}

export interface AIMessage {
  type: 'whatsapp' | 'email'
  content: string
  subject?: string
}

export interface AuditLogEntry {
  id: string
  action: string
  entity: string
  entityId: string
  userName: string
  userAvatar?: string
  oldData?: Record<string, unknown>
  newData?: Record<string, unknown>
  ipAddress: string
  createdAt: string
}
