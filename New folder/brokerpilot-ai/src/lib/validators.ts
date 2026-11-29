import { z } from "zod";

export const leadSchema = z.object({
  name: z.string().min(1, "Name is required"),
  phone: z.string().optional(),
  whatsapp: z.string().optional(),
  email: z.string().email().optional().or(z.literal("")),
  nationality: z.string().optional(),
  budget: z.coerce.number().positive().optional(),
  currency: z.string().default("AED"),
  propertyType: z.string().optional(),
  bedrooms: z.coerce.number().int().min(0).max(20).optional(),
  bathrooms: z.coerce.number().int().min(0).max(20).optional(),
  location: z.string().optional(),
  purpose: z.string().optional(),
  amenities: z.string().optional(),
  notes: z.string().optional(),
  tags: z.string().optional(),
  status: z
    .enum([
      "NEW",
      "CONTACTED",
      "QUALIFIED",
      "VIEWING",
      "NEGOTIATION",
      "CONVERTED",
      "LOST",
    ])
    .optional(),
  source: z.string().optional(),
  leadScore: z.enum(["HOT", "WARM", "COLD"]).optional(),
  assignedAgentId: z.string().optional(),
  lastContactedAt: z.string().optional(),
  nextFollowUpAt: z.string().optional(),
});

export const clientSchema = z.object({
  name: z.string().min(1, "Name is required"),
  phone: z.string().optional(),
  whatsapp: z.string().optional(),
  email: z.string().email().optional().or(z.literal("")),
  nationality: z.string().optional(),
  passportNumber: z.string().optional(),
  address: z.string().optional(),
  type: z.enum(["BUYER", "SELLER", "TENANT", "LANDLORD"]),
  leadId: z.string().optional(),
  assignedAgentId: z.string().optional(),
});

export const propertySchema = z.object({
  title: z.string().min(1, "Title is required"),
  description: z.string().optional(),
  developer: z.string().optional(),
  community: z.string().optional(),
  location: z.string().optional(),
  address: z.string().optional(),
  price: z.coerce.number().positive("Price must be positive"),
  currency: z.string().default("AED"),
  propertyType: z.string().min(1, "Property type is required"),
  bedrooms: z.coerce.number().int().min(0).max(20).optional(),
  bathrooms: z.coerce.number().int().min(0).max(20).optional(),
  area: z.coerce.number().positive().optional(),
  areaUnit: z.string().default("sqft"),
  completionStatus: z.enum(["OFF_PLAN", "READY", "UNDER_CONSTRUCTION"]),
  handoverDate: z.string().optional(),
  paymentPlan: z.any().optional(),
  furnishing: z.string().optional(),
  amenities: z.string().optional(),
  status: z
    .enum(["AVAILABLE", "SOLD", "RESERVED", "RENTED", "OFF_MARKET"])
    .default("AVAILABLE"),
  isFeatured: z.boolean().default(false),
  images: z.any().optional(),
  videoUrl: z.string().optional(),
  brochureUrl: z.string().optional(),
  latitude: z.coerce.number().optional(),
  longitude: z.coerce.number().optional(),
});

export const dealSchema = z.object({
  title: z.string().min(1, "Title is required"),
  value: z.coerce.number().positive("Value must be positive"),
  currency: z.string().default("AED"),
  stage: z
    .enum([
      "NEW_LEAD",
      "CONTACTED",
      "VIEWING",
      "NEGOTIATION",
      "BOOKING",
      "SOLD",
      "LOST",
    ])
    .optional(),
  probability: z.coerce.number().min(0).max(100).optional(),
  clientId: z.string().optional(),
  propertyId: z.string().optional(),
  assignedAgentId: z.string().optional(),
  notes: z.string().optional(),
  expectedCloseDate: z.string().optional(),
});

export const taskSchema = z.object({
  title: z.string().min(1, "Title is required"),
  description: z.string().optional(),
  type: z.enum([
    "CALL",
    "EMAIL",
    "WHATSAPP",
    "VIEWING",
    "MEETING",
    "FOLLOW_UP",
    "CONTRACT",
    "PAYMENT",
  ]),
  status: z.enum(["PENDING", "IN_PROGRESS", "COMPLETED", "CANCELLED"]).optional(),
  priority: z.enum(["LOW", "MEDIUM", "HIGH", "URGENT"]).default("MEDIUM"),
  dueDate: z.string().optional(),
  dueTime: z.string().optional(),
  reminder: z.string().optional(),
  leadId: z.string().optional(),
  clientId: z.string().optional(),
  dealId: z.string().optional(),
  assignedToId: z.string().optional(),
});

export const contractSchema = z.object({
  title: z.string().min(1, "Title is required"),
  type: z.enum(["RESERVATION", "BOOKING", "COMMISSION", "OFFER_LETTER", "OTHER"]),
  status: z
    .enum(["DRAFT", "GENERATED", "SENT", "SIGNED", "CANCELLED", "EXPIRED"])
    .optional(),
  buyerName: z.string().optional(),
  sellerName: z.string().optional(),
  propertyTitle: z.string().optional(),
  dealId: z.string().optional(),
  propertyId: z.string().optional(),
  price: z.coerce.number().positive().optional(),
  currency: z.string().optional(),
  commissionPct: z.coerce.number().min(0).max(100).optional(),
  commissionAmt: z.coerce.number().positive().optional(),
  terms: z.string().optional(),
  content: z.string().optional(),
});

export const calendarEventSchema = z.object({
  title: z.string().min(1, "Title is required"),
  description: z.string().optional(),
  type: z.enum(["VIEWING", "CALL", "MEETING", "FOLLOW_UP", "REMINDER", "CONTRACT", "OTHER"]),
  startAt: z.string().min(1, "Start date is required"),
  endAt: z.string().min(1, "End date is required"),
  allDay: z.boolean().optional(),
  location: z.string().optional(),
  leadId: z.string().optional(),
  clientId: z.string().optional(),
  propertyId: z.string().optional(),
  dealId: z.string().optional(),
});

export type LeadInput = z.infer<typeof leadSchema>;
export type ClientInput = z.infer<typeof clientSchema>;
export type PropertyInput = z.infer<typeof propertySchema>;
export type DealInput = z.infer<typeof dealSchema>;
export type TaskInput = z.infer<typeof taskSchema>;
export type ContractInput = z.infer<typeof contractSchema>;
export type CalendarEventInput = z.infer<typeof calendarEventSchema>;
