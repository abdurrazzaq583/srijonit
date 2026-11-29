import { prisma } from "@/lib/prisma";
import { type Role } from "@prisma/client";
import { getUserFromSession } from "@/lib/auth-standalone";

export interface AuthUser {
  id: string;
  email: string;
  name: string;
  role: Role;
  organizationId: string;
  avatar?: string | null;
}

export async function getAuthUser(): Promise<AuthUser | null> {
  const user = await getUserFromSession();
  if (!user) return null;
  return {
    id: user.id,
    email: user.email,
    name: user.name,
    role: user.role as Role,
    organizationId: user.organizationId,
    avatar: user.avatar,
  };
}

export async function requireAuth(): Promise<AuthUser> {
  const user = await getAuthUser();
  if (!user) throw new Error("UNAUTHORIZED");
  return user;
}

export async function getOrgId(): Promise<string | null> {
  const user = await getAuthUser();
  return user?.organizationId ?? null;
}

export async function requireOrgId(): Promise<string> {
  const orgId = await getOrgId();
  if (!orgId) throw new Error("UNAUTHORIZED");
  return orgId;
}

export function requireRole(user: AuthUser, roles: Role[]) {
  if (!roles.includes(user.role)) throw new Error("FORBIDDEN");
}

export function isOwner(user: AuthUser): boolean {
  return user.role === "OWNER";
}

export function isManagerOrAbove(user: AuthUser): boolean {
  return user.role === "OWNER" || user.role === "MANAGER";
}

export async function getOrgIdAndUser() {
  const user = await requireAuth();
  return { orgId: user.organizationId, user };
}
