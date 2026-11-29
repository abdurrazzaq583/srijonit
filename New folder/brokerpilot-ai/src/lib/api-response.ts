import { NextResponse } from "next/server";

export interface ApiSuccess<T = unknown> {
  success: true;
  data: T;
  pagination?: {
    page: number;
    limit: number;
    total: number;
    totalPages: number;
  };
}

export function apiSuccess<T>(data: T, status = 200, pagination?: ApiSuccess<T>["pagination"]): NextResponse {
  const body: ApiSuccess<T> = { success: true, data };
  if (pagination) body.pagination = pagination;
  return NextResponse.json(body, { status });
}

export function apiCreated<T>(data: T): NextResponse {
  return apiSuccess(data, 201);
}

export function apiError(error: string, status = 400): NextResponse {
  return NextResponse.json({ success: false, error }, { status });
}

export function apiUnauthorized(): NextResponse {
  return apiError("Unauthorized", 401);
}

export function apiForbidden(): NextResponse {
  return apiError("Forbidden", 403);
}

export function apiNotFound(resource = "Resource"): NextResponse {
  return apiError(`${resource} not found`, 404);
}

export function apiValidationError(details: unknown): NextResponse {
  return NextResponse.json({ success: false, error: "Validation failed", details }, { status: 422 });
}

export function apiInternal(error = "Internal server error"): NextResponse {
  return apiError(error, 500);
}

export function parseSearchParams(url: string) {
  const { searchParams } = new URL(url);
  return {
    search: searchParams.get("search") || "",
    page: parseInt(searchParams.get("page") || "1"),
    limit: parseInt(searchParams.get("limit") || "20"),
    sort: searchParams.get("sort") || "createdAt",
    order: (searchParams.get("order") || "desc") as "asc" | "desc",
    get: (key: string) => searchParams.get(key) || "",
    getNumber: (key: string) => {
      const v = searchParams.get(key);
      return v ? Number(v) : undefined;
    },
  };
}
