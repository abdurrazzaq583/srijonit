import { prisma } from "@/lib/prisma";
import type { Plan } from "@prisma/client";

interface PlanConfig {
  name: string;
  monthlyPrice: number;
  maxAgents: number;
  maxLeads: number;
  features: string[];
}

const PLANS: Record<Plan, PlanConfig> = {
  STARTER: {
    name: "Starter",
    monthlyPrice: 29,
    maxAgents: 1,
    maxLeads: 200,
    features: [
      "1 Agent Seat",
      "Up to 200 Leads",
      "Basic CRM",
      "Property Management",
      "Task Management",
    ],
  },
  PRO: {
    name: "Professional",
    monthlyPrice: 79,
    maxAgents: 5,
    maxLeads: Infinity,
    features: [
      "5 Agent Seats",
      "Unlimited Leads",
      "Full CRM",
      "Property Management",
      "Task Management",
      "AI Lead Scoring",
      "AI Message Generation",
      "Deal Pipeline",
      "Commission Tracking",
    ],
  },
  AGENCY: {
    name: "Agency",
    monthlyPrice: 199,
    maxAgents: Infinity,
    maxLeads: Infinity,
    features: [
      "Unlimited Agents",
      "Unlimited Leads",
      "Full CRM",
      "Property Management",
      "Task Management",
      "AI Lead Scoring",
      "AI Message Generation",
      "AI Chat Assistant",
      "Property Matching",
      "Deal Pipeline",
      "Commission Tracking",
      "Contract Management",
      "Calendar Integration",
      "Audit Logs",
      "Priority Support",
    ],
  },
};

export function getPlanConfig(plan: Plan): PlanConfig {
  return PLANS[plan];
}

export async function getOrgUsage(orgId: string) {
  const [agentCount, leadCount, clientCount, dealCount, propertyCount] =
    await Promise.all([
      prisma.user.count({
        where: { organizationId: orgId, isActive: true },
      }),
      prisma.lead.count({ where: { organizationId: orgId } }),
      prisma.client.count({ where: { organizationId: orgId } }),
      prisma.deal.count({ where: { organizationId: orgId } }),
      prisma.property.count({ where: { organizationId: orgId } }),
    ]);

  return { agentCount, leadCount, clientCount, dealCount, propertyCount };
}

export async function checkSubscriptionLimit(
  orgId: string,
  type: "agents" | "leads"
): Promise<{ allowed: boolean; current: number; limit: number; plan: Plan }> {
  const org = await prisma.organization.findUniqueOrThrow({
    where: { id: orgId },
    select: { plan: true },
  });

  const planConfig = getPlanConfig(org.plan);

  if (type === "agents") {
    const current = await prisma.user.count({
      where: { organizationId: orgId, isActive: true },
    });
    const limit = planConfig.maxAgents;
    return {
      allowed: current < limit,
      current,
      limit,
      plan: org.plan,
    };
  }

  if (type === "leads") {
    const current = await prisma.lead.count({
      where: { organizationId: orgId },
    });
    const limit = planConfig.maxLeads;
    return {
      allowed: current < limit,
      current,
      limit: limit === Infinity ? -1 : limit,
      plan: org.plan,
    };
  }

  throw new Error(`Unknown limit type: ${type}`);
}
