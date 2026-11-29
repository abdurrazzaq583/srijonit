import {
  LayoutDashboard, Users, UserCheck, Building2, Sparkles,
  CheckSquare, GitBranch, BarChart3, MessageSquare, Settings,
  CalendarDays, DollarSign, Shield, type LucideIcon
} from 'lucide-react'

export interface NavItem {
  label: string
  href: string
  icon: LucideIcon
  badge?: number
}

export const NAV_ITEMS: NavItem[] = [
  { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
  { label: 'Leads', href: '/leads', icon: Users },
  { label: 'Clients', href: '/clients', icon: UserCheck },
  { label: 'Properties', href: '/properties', icon: Building2 },
  { label: 'AI Matching', href: '/ai-matching', icon: Sparkles },
  { label: 'Tasks', href: '/tasks', icon: CheckSquare },
  { label: 'Deals', href: '/deals', icon: GitBranch },
  { label: 'Analytics', href: '/analytics', icon: BarChart3 },
  { label: 'Messages', href: '/messages', icon: MessageSquare },
  { label: 'Calendar', href: '/calendar', icon: CalendarDays },
  { label: 'Commission', href: '/commission', icon: DollarSign },
  { label: 'Audit Logs', href: '/audit-logs', icon: Shield },
  { label: 'Settings', href: '/settings', icon: Settings },
]

export const LEAD_SOURCES = [
  'Website', 'Referral', 'Property Portal', 'Cold Call', 
  'Social Media', 'Walk-in', 'Agent Referral', 'Advertisement'
] as const

export const PROPERTY_TYPES = [
  'Apartment', 'Villa', 'Townhouse', 'Studio', 'Penthouse', 
  'Duplex', 'Office', 'Retail', 'Warehouse', 'Land'
] as const

export const CURRENCIES = ['AED', 'USD', 'GBP', 'SAR', 'QAR'] as const

export const COUNTRIES = [
  'UAE', 'Saudi Arabia', 'Qatar', 'UK', 'USA', 
  'India', 'Pakistan', 'Egypt', 'China', 'Russia',
  'Germany', 'France', 'Canada', 'Australia', 'Japan'
] as const

export const DEAL_STAGES = [
  { id: 'NEW_LEAD', label: 'New Lead', color: '#3b82f6' },
  { id: 'CONTACTED', label: 'Contacted', color: '#06b6d4' },
  { id: 'VIEWING', label: 'Viewing', color: '#eab308' },
  { id: 'NEGOTIATION', label: 'Negotiation', color: '#f97316' },
  { id: 'BOOKING', label: 'Booking', color: '#a855f7' },
  { id: 'SOLD', label: 'Won', color: '#22c55e' },
  { id: 'LOST', label: 'Lost', color: '#ef4444' },
] as const

export const PLAN_LIMITS = {
  starter: { agents: 1, leads: 200, properties: 50, aiRequests: 100 },
  pro: { agents: 5, leads: -1, properties: 500, aiRequests: 1000 },
  agency: { agents: -1, leads: -1, properties: -1, aiRequests: -1 },
} as const

export const COMMISSION_STATUS = ['PENDING', 'PAID', 'CANCELLED'] as const
