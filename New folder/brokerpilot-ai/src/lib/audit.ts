import { prisma } from "@/lib/prisma";
import { type Prisma } from "@prisma/client";

type AuditAction = "CREATE" | "UPDATE" | "DELETE" | "LOGIN" | "LOGOUT";

interface LogAuditParams {
  action: AuditAction;
  entity: string;
  entityId: string;
  orgId: string;
  userId?: string;
  oldData?: Record<string, unknown>;
  newData?: Record<string, unknown>;
  ipAddress?: string;
}

export async function logAudit(params: LogAuditParams): Promise<void> {
  try {
    await prisma.auditLog.create({
      data: {
        action: params.action,
        entity: params.entity,
        entityId: params.entityId,
        organizationId: params.orgId,
        userId: params.userId || null,
        oldData: (params.oldData as Prisma.InputJsonValue) || undefined,
        newData: (params.newData as Prisma.InputJsonValue) || undefined,
        ipAddress: params.ipAddress || null,
      },
    });
  } catch (error) {
    console.error("Failed to create audit log:", error);
  }
}
