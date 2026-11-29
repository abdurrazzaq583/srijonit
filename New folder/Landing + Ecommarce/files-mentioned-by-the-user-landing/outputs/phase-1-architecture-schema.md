# Phase 1: Project Folder Structure and Database Schema Design

Project: Sky Gohira Internet + E-commerce + ERP Inventory Combo

## Existing Site Summary

Current zip contains a pure PHP + MySQL ISP landing/admin site.

Existing visitor content that must be preserved:

- Hero section
- About cards
- Services
- Internet packages
- Customer reviews
- Coverage/service locations
- New connection request modal
- Pay bill guide with step images
- Secure payment/pay bill modal
- Important links and policy modals
- Contact/footer information
- Customer Self Care, Movie Server, Live TV, Stuff Panel links

Existing admin content that must stay:

- About Cards
- Services
- Internet Packages
- Customer Reviews
- Service Locations
- Pay Guides
- New Connection Requests
- Site Settings
- Users

New e-commerce/admin modules will be added beside the existing ISP modules, not replacing them.

## Recommended Stack for the New Version

- Frontend: Next.js App Router, TypeScript, Tailwind CSS, DaisyUI
- Admin UI: Same Next.js app under `/admin`
- Backend: Node.js + Express.js + TypeScript
- Database: PostgreSQL
- ORM: Prisma
- Auth: JWT access token + refresh token, role-based access control
- Cache/Queue: Redis + BullMQ
- Payments: Stripe, bKash, SSLCommerz adapter-ready payment module
- File storage: Local uploads first, S3-compatible storage later

## High-Level Architecture

```text
Visitor Landing Page
  - ISP landing sections
  - Product section
  - Product detail
  - Cart
  - Checkout
  - Payment result

Admin Panel
  - Existing ISP content manager
  - E-commerce products
  - Categories/brands
  - Inventory
  - Warehouses
  - Stock movements
  - Suppliers
  - Purchase orders
  - Orders
  - Returns/refunds
  - Reports
  - Users/roles

Backend API
  - Auth and RBAC
  - CMS content
  - Product catalog
  - Cart and checkout
  - Order workflow
  - Payment webhooks
  - Inventory stock locking
  - Stock ledger
  - Supplier and PO management
  - Reporting

PostgreSQL
  - Normalized commerce/inventory data
  - Existing landing content preserved as CMS tables

Redis
  - Checkout stock locks
  - Payment/order queues
  - Low stock alert jobs
```

## Complete Folder Structure

```text
sky-gohira-combo/
  apps/
    web/
      app/
        (public)/
          page.tsx
          products/
            page.tsx
            [slug]/
              page.tsx
          cart/
            page.tsx
          checkout/
            page.tsx
          payment/
            success/
              page.tsx
            failed/
              page.tsx
        admin/
          layout.tsx
          page.tsx
          cms/
            page.tsx
          products/
            page.tsx
            new/
              page.tsx
            [id]/
              page.tsx
          inventory/
            page.tsx
          stock-logs/
            page.tsx
          warehouses/
            page.tsx
          suppliers/
            page.tsx
          purchase-orders/
            page.tsx
          orders/
            page.tsx
            [id]/
              page.tsx
          returns/
            page.tsx
          reports/
            page.tsx
          users/
            page.tsx
        api/
          health/
            route.ts
      components/
        landing/
          Hero.tsx
          IspPackages.tsx
          ProductSection.tsx
          PayGuide.tsx
          Coverage.tsx
          Reviews.tsx
          Footer.tsx
        ecommerce/
          ProductCard.tsx
          ProductFilters.tsx
          CartDrawer.tsx
          CheckoutForm.tsx
        admin/
          AdminShell.tsx
          DataTable.tsx
          StatCard.tsx
          StockBadge.tsx
          OrderStatusStepper.tsx
        ui/
          DaisyButton.tsx
          DaisyModal.tsx
          DaisyInput.tsx
      lib/
        api-client.ts
        auth-client.ts
        money.ts
        stock-status.ts
      store/
        cart.store.ts
        auth.store.ts
      styles/
        globals.css
      public/
        img/
        uploads/
      tailwind.config.ts
      package.json

    api/
      src/
        main.ts
        app.ts
        config/
          env.ts
          cors.ts
          redis.ts
        common/
          errors.ts
          middleware/
            auth.middleware.ts
            rbac.middleware.ts
            validate.middleware.ts
          utils/
            ids.ts
            money.ts
            pagination.ts
        modules/
          auth/
            auth.routes.ts
            auth.controller.ts
            auth.service.ts
            auth.schemas.ts
          cms/
            cms.routes.ts
            cms.controller.ts
            cms.service.ts
          users/
            users.routes.ts
            users.controller.ts
            users.service.ts
          catalog/
            product.routes.ts
            product.controller.ts
            product.service.ts
            product.schemas.ts
          cart/
            cart.routes.ts
            cart.controller.ts
            cart.service.ts
          checkout/
            checkout.routes.ts
            checkout.controller.ts
            checkout.service.ts
            stock-lock.service.ts
          orders/
            order.routes.ts
            order.controller.ts
            order.service.ts
            order-workflow.service.ts
          inventory/
            inventory.routes.ts
            inventory.controller.ts
            inventory.service.ts
            stock-ledger.service.ts
            low-stock.service.ts
          suppliers/
            supplier.routes.ts
            supplier.controller.ts
            supplier.service.ts
          purchase-orders/
            po.routes.ts
            po.controller.ts
            po.service.ts
          returns/
            return.routes.ts
            return.controller.ts
            return.service.ts
          payments/
            payment.routes.ts
            payment.controller.ts
            payment.service.ts
            gateways/
              stripe.gateway.ts
              bkash.gateway.ts
              sslcommerz.gateway.ts
          reports/
            report.routes.ts
            report.controller.ts
            report.service.ts
        jobs/
          queues.ts
          processors/
            low-stock.processor.ts
            payment-webhook.processor.ts
            order-email.processor.ts
        prisma/
          client.ts
      package.json
      tsconfig.json

  packages/
    database/
      prisma/
        schema.prisma
        seed.ts
      package.json
    shared/
      src/
        roles.ts
        order-status.ts
        inventory.ts
        payment.ts
      package.json

  docker-compose.yml
  .env.example
  package.json
  pnpm-workspace.yaml
  README.md
```

## Prisma Schema

Save as:

`packages/database/prisma/schema.prisma`

```prisma
generator client {
  provider = "prisma-client-js"
}

datasource db {
  provider = "postgresql"
  url      = env("DATABASE_URL")
}

enum UserRole {
  ADMIN
  EDITOR
  INVENTORY_MANAGER
  CUSTOMER
}

enum UserStatus {
  ACTIVE
  BLOCKED
}

enum ProductStatus {
  DRAFT
  ACTIVE
  ARCHIVED
}

enum StockStatus {
  IN_STOCK
  LOW_STOCK
  OUT_OF_STOCK
}

enum StockMovementType {
  RECEIVED
  SOLD
  RETURNED
  DAMAGED
  WASTED
  ADJUSTED
  TRANSFER_IN
  TRANSFER_OUT
  RESERVED
  RELEASED
}

enum OrderStatus {
  CART
  CHECKOUT_STARTED
  PAYMENT_PENDING
  ORDER_PLACED
  PROCESSING
  PACKED
  SHIPPED
  DELIVERED
  CANCELED
  REFUNDED
  FAILED
}

enum PaymentStatus {
  INITIATED
  PENDING
  PAID
  FAILED
  CANCELED
  REFUNDED
}

enum PaymentProvider {
  STRIPE
  BKASH
  SSLCOMMERZ
  MANUAL
}

enum PurchaseOrderStatus {
  DRAFT
  SENT
  PARTIALLY_RECEIVED
  RECEIVED
  CANCELED
}

enum ReturnStatus {
  REQUESTED
  APPROVED
  REJECTED
  RECEIVED
  REFUNDED
}

model User {
  id           String     @id @default(cuid())
  name         String
  email        String     @unique
  phone        String?
  passwordHash String
  role         UserRole   @default(CUSTOMER)
  status       UserStatus @default(ACTIVE)
  createdAt    DateTime   @default(now())
  updatedAt    DateTime   @updatedAt

  addresses    Address[]
  carts        Cart[]
  orders       Order[]
  stockLogs    StockLog[] @relation("StockLogActor")
  refreshTokens RefreshToken[]
}

model RefreshToken {
  id        String   @id @default(cuid())
  tokenHash String   @unique
  userId    String
  expiresAt DateTime
  revokedAt DateTime?
  createdAt DateTime @default(now())

  user User @relation(fields: [userId], references: [id], onDelete: Cascade)
}

model Address {
  id          String   @id @default(cuid())
  userId      String?
  name        String
  phone       String
  line1       String
  line2       String?
  city        String
  district    String?
  postalCode  String?
  country     String   @default("Bangladesh")
  isDefault   Boolean  @default(false)
  createdAt   DateTime @default(now())
  updatedAt   DateTime @updatedAt

  user   User?   @relation(fields: [userId], references: [id], onDelete: SetNull)
  orders Order[]
}

model CmsSection {
  id        String   @id @default(cuid())
  key       String   @unique
  title     String?
  data      Json
  active    Boolean  @default(true)
  sortOrder Int      @default(999)
  createdAt DateTime @default(now())
  updatedAt DateTime @updatedAt
}

model CmsItem {
  id        String   @id @default(cuid())
  type      String
  data      Json
  active    Boolean  @default(true)
  sortOrder Int      @default(999)
  createdAt DateTime @default(now())
  updatedAt DateTime @updatedAt

  @@index([type, active, sortOrder])
}

model Category {
  id          String    @id @default(cuid())
  name        String
  slug        String    @unique
  description String?
  imageUrl    String?
  parentId    String?
  active      Boolean   @default(true)
  sortOrder   Int       @default(999)
  createdAt   DateTime  @default(now())
  updatedAt   DateTime  @updatedAt

  parent   Category?  @relation("CategoryTree", fields: [parentId], references: [id])
  children Category[] @relation("CategoryTree")
  products Product[]
}

model Brand {
  id        String    @id @default(cuid())
  name      String
  slug      String    @unique
  logoUrl   String?
  active    Boolean   @default(true)
  createdAt DateTime  @default(now())
  updatedAt DateTime  @updatedAt

  products Product[]
}

model Supplier {
  id          String   @id @default(cuid())
  name        String
  contactName String?
  phone       String?
  email       String?
  address     String?
  notes       String?
  active      Boolean  @default(true)
  createdAt   DateTime @default(now())
  updatedAt   DateTime @updatedAt

  products       ProductSupplier[]
  purchaseOrders PurchaseOrder[]
}

model Product {
  id                String        @id @default(cuid())
  sku               String        @unique
  name              String
  slug              String        @unique
  shortDescription  String?
  description       String?
  status            ProductStatus @default(DRAFT)
  categoryId        String?
  brandId           String?
  price             Decimal       @db.Decimal(12, 2)
  compareAtPrice    Decimal?      @db.Decimal(12, 2)
  costPrice         Decimal?      @db.Decimal(12, 2)
  lowStockThreshold Int           @default(5)
  trackInventory    Boolean       @default(true)
  allowBackorder    Boolean       @default(false)
  weightGram        Int?
  metaTitle         String?
  metaDescription   String?
  createdAt         DateTime      @default(now())
  updatedAt         DateTime      @updatedAt

  category      Category?          @relation(fields: [categoryId], references: [id], onDelete: SetNull)
  brand         Brand?             @relation(fields: [brandId], references: [id], onDelete: SetNull)
  images        ProductImage[]
  variants      ProductVariant[]
  suppliers     ProductSupplier[]
  inventory     InventoryStock[]
  stockLogs     StockLog[]
  cartItems     CartItem[]
  orderItems    OrderItem[]
  purchaseItems PurchaseOrderItem[]
  returnItems   ReturnItem[]

  @@index([status, categoryId, brandId])
}

model ProductVariant {
  id                String   @id @default(cuid())
  productId         String
  sku               String   @unique
  name              String
  attributes        Json
  price             Decimal? @db.Decimal(12, 2)
  compareAtPrice    Decimal? @db.Decimal(12, 2)
  costPrice         Decimal? @db.Decimal(12, 2)
  lowStockThreshold Int?
  active            Boolean  @default(true)
  createdAt         DateTime @default(now())
  updatedAt         DateTime @updatedAt

  product       Product              @relation(fields: [productId], references: [id], onDelete: Cascade)
  inventory     InventoryStock[]
  stockLogs     StockLog[]
  cartItems     CartItem[]
  orderItems    OrderItem[]
  purchaseItems PurchaseOrderItem[]
  returnItems   ReturnItem[]
}

model ProductImage {
  id        String   @id @default(cuid())
  productId String
  url       String
  alt       String?
  sortOrder Int      @default(999)
  createdAt DateTime @default(now())

  product Product @relation(fields: [productId], references: [id], onDelete: Cascade)
}

model ProductSupplier {
  id         String   @id @default(cuid())
  productId  String
  supplierId String
  supplierSku String?
  leadTimeDays Int?
  isPrimary  Boolean @default(false)
  createdAt  DateTime @default(now())

  product  Product  @relation(fields: [productId], references: [id], onDelete: Cascade)
  supplier Supplier @relation(fields: [supplierId], references: [id], onDelete: Cascade)

  @@unique([productId, supplierId])
}

model Warehouse {
  id        String   @id @default(cuid())
  name      String
  code      String   @unique
  address   String?
  phone     String?
  active    Boolean  @default(true)
  createdAt DateTime @default(now())
  updatedAt DateTime @updatedAt

  inventory      InventoryStock[]
  stockLogs      StockLog[]
  purchaseOrders PurchaseOrder[]
}

model InventoryStock {
  id          String      @id @default(cuid())
  productId   String
  variantId   String?
  warehouseId String
  quantity    Int         @default(0)
  reserved    Int         @default(0)
  damaged     Int         @default(0)
  status      StockStatus @default(OUT_OF_STOCK)
  updatedAt   DateTime    @updatedAt

  product   Product         @relation(fields: [productId], references: [id], onDelete: Cascade)
  variant   ProductVariant? @relation(fields: [variantId], references: [id], onDelete: Cascade)
  warehouse Warehouse       @relation(fields: [warehouseId], references: [id], onDelete: Cascade)

  @@unique([productId, variantId, warehouseId])
  @@index([warehouseId, status])
}

model StockLog {
  id          String            @id @default(cuid())
  productId   String
  variantId   String?
  warehouseId String
  actorId     String?
  type        StockMovementType
  quantity    Int
  beforeQty   Int
  afterQty    Int
  reference   String?
  note        String?
  metadata    Json?
  createdAt   DateTime          @default(now())

  product   Product         @relation(fields: [productId], references: [id], onDelete: Cascade)
  variant   ProductVariant? @relation(fields: [variantId], references: [id], onDelete: SetNull)
  warehouse Warehouse       @relation(fields: [warehouseId], references: [id], onDelete: Cascade)
  actor     User?           @relation("StockLogActor", fields: [actorId], references: [id], onDelete: SetNull)

  @@index([productId, variantId, warehouseId, createdAt])
  @@index([type, createdAt])
}

model StockLock {
  id          String   @id @default(cuid())
  cartId      String?
  orderId     String?
  productId   String
  variantId   String?
  warehouseId String
  quantity    Int
  expiresAt   DateTime
  releasedAt  DateTime?
  createdAt   DateTime @default(now())

  @@index([expiresAt, releasedAt])
  @@index([productId, variantId, warehouseId])
}

model Cart {
  id        String   @id @default(cuid())
  userId    String?
  sessionId String?
  createdAt DateTime @default(now())
  updatedAt DateTime @updatedAt

  user  User?      @relation(fields: [userId], references: [id], onDelete: Cascade)
  items CartItem[]
}

model CartItem {
  id        String   @id @default(cuid())
  cartId    String
  productId String
  variantId String?
  quantity  Int
  price     Decimal  @db.Decimal(12, 2)
  createdAt DateTime @default(now())
  updatedAt DateTime @updatedAt

  cart    Cart            @relation(fields: [cartId], references: [id], onDelete: Cascade)
  product Product         @relation(fields: [productId], references: [id], onDelete: Cascade)
  variant ProductVariant? @relation(fields: [variantId], references: [id], onDelete: SetNull)

  @@unique([cartId, productId, variantId])
}

model Order {
  id                String        @id @default(cuid())
  orderNumber       String        @unique
  userId            String?
  addressId         String?
  status            OrderStatus   @default(PAYMENT_PENDING)
  paymentStatus     PaymentStatus @default(INITIATED)
  subtotal          Decimal       @db.Decimal(12, 2)
  discountTotal     Decimal       @default(0) @db.Decimal(12, 2)
  shippingTotal     Decimal       @default(0) @db.Decimal(12, 2)
  taxTotal          Decimal       @default(0) @db.Decimal(12, 2)
  grandTotal        Decimal       @db.Decimal(12, 2)
  customerName      String
  customerPhone     String
  customerEmail     String?
  shippingAddress   Json
  notes             String?
  placedAt          DateTime?
  canceledAt        DateTime?
  deliveredAt       DateTime?
  createdAt         DateTime      @default(now())
  updatedAt         DateTime      @updatedAt

  user     User?       @relation(fields: [userId], references: [id], onDelete: SetNull)
  address  Address?    @relation(fields: [addressId], references: [id], onDelete: SetNull)
  items    OrderItem[]
  payments Payment[]
  returns  Return[]

  @@index([status, createdAt])
  @@index([userId, createdAt])
}

model OrderItem {
  id          String   @id @default(cuid())
  orderId     String
  productId   String
  variantId   String?
  warehouseId String?
  sku         String
  name        String
  quantity    Int
  unitPrice   Decimal  @db.Decimal(12, 2)
  totalPrice  Decimal  @db.Decimal(12, 2)
  createdAt   DateTime @default(now())

  order   Order           @relation(fields: [orderId], references: [id], onDelete: Cascade)
  product Product         @relation(fields: [productId], references: [id], onDelete: Restrict)
  variant ProductVariant? @relation(fields: [variantId], references: [id], onDelete: SetNull)
  returns ReturnItem[]
}

model Payment {
  id                 String          @id @default(cuid())
  orderId            String
  provider           PaymentProvider
  status             PaymentStatus   @default(INITIATED)
  amount             Decimal         @db.Decimal(12, 2)
  currency           String          @default("BDT")
  transactionId      String?
  providerPaymentId  String?
  providerResponse   Json?
  paidAt             DateTime?
  failedAt           DateTime?
  createdAt          DateTime        @default(now())
  updatedAt          DateTime        @updatedAt

  order Order @relation(fields: [orderId], references: [id], onDelete: Cascade)

  @@index([provider, transactionId])
}

model SupplierPaymentTerm {
  id          String   @id @default(cuid())
  name        String
  description String?
  days        Int      @default(0)
  createdAt   DateTime @default(now())
}

model PurchaseOrder {
  id          String              @id @default(cuid())
  poNumber    String              @unique
  supplierId  String
  warehouseId String
  status      PurchaseOrderStatus @default(DRAFT)
  subtotal    Decimal             @default(0) @db.Decimal(12, 2)
  taxTotal    Decimal             @default(0) @db.Decimal(12, 2)
  grandTotal  Decimal             @default(0) @db.Decimal(12, 2)
  expectedAt  DateTime?
  receivedAt  DateTime?
  notes       String?
  createdAt   DateTime            @default(now())
  updatedAt   DateTime            @updatedAt

  supplier  Supplier            @relation(fields: [supplierId], references: [id], onDelete: Restrict)
  warehouse Warehouse           @relation(fields: [warehouseId], references: [id], onDelete: Restrict)
  items     PurchaseOrderItem[]

  @@index([status, createdAt])
}

model PurchaseOrderItem {
  id              String   @id @default(cuid())
  purchaseOrderId String
  productId        String
  variantId        String?
  quantityOrdered  Int
  quantityReceived Int      @default(0)
  unitCost         Decimal  @db.Decimal(12, 2)
  totalCost        Decimal  @db.Decimal(12, 2)
  createdAt        DateTime @default(now())

  purchaseOrder PurchaseOrder  @relation(fields: [purchaseOrderId], references: [id], onDelete: Cascade)
  product       Product        @relation(fields: [productId], references: [id], onDelete: Restrict)
  variant       ProductVariant? @relation(fields: [variantId], references: [id], onDelete: SetNull)
}

model Return {
  id          String       @id @default(cuid())
  returnNumber String      @unique
  orderId     String
  status      ReturnStatus @default(REQUESTED)
  reason      String?
  refundTotal Decimal      @default(0) @db.Decimal(12, 2)
  createdAt   DateTime     @default(now())
  updatedAt   DateTime     @updatedAt

  order Order        @relation(fields: [orderId], references: [id], onDelete: Cascade)
  items ReturnItem[]
}

model ReturnItem {
  id            String   @id @default(cuid())
  returnId      String
  orderItemId   String
  productId     String
  variantId     String?
  quantity      Int
  restockable   Boolean  @default(true)
  receivedQty   Int      @default(0)
  refundAmount  Decimal  @default(0) @db.Decimal(12, 2)
  createdAt     DateTime @default(now())

  return    Return          @relation(fields: [returnId], references: [id], onDelete: Cascade)
  orderItem OrderItem       @relation(fields: [orderItemId], references: [id], onDelete: Restrict)
  product   Product         @relation(fields: [productId], references: [id], onDelete: Restrict)
  variant   ProductVariant? @relation(fields: [variantId], references: [id], onDelete: SetNull)
}

model AdminNotification {
  id        String   @id @default(cuid())
  type      String
  title     String
  message   String
  data      Json?
  readAt    DateTime?
  createdAt DateTime @default(now())

  @@index([readAt, createdAt])
}
```

## Existing CMS Mapping

The current `site_content` and `items` tables map cleanly to the new CMS models:

```text
site_content.content_key = "main" -> CmsSection.key = "main"
site_content.data                 -> CmsSection.data

items.item_type = "about"         -> CmsItem.type = "about"
items.item_type = "services"      -> CmsItem.type = "services"
items.item_type = "packages"      -> CmsItem.type = "ispPackages"
items.item_type = "reviews"       -> CmsItem.type = "reviews"
items.item_type = "coverage"      -> CmsItem.type = "coverage"
items.item_type = "payGuides"     -> CmsItem.type = "payGuides"
connection_requests               -> keep as ConnectionRequest model in next schema phase if desired
```

## Admin Menu After E-commerce Addition

```text
Dashboard
Landing CMS
  - Hero/Site Settings
  - About
  - Services
  - ISP Packages
  - Reviews
  - Coverage
  - Pay Guides
  - New Connection Requests

E-commerce
  - Products
  - Categories
  - Brands
  - Orders
  - Returns/Refunds
  - Customers

Inventory/ERP
  - Inventory Dashboard
  - Warehouses
  - Stock Movements
  - Low Stock Alerts
  - Suppliers
  - Purchase Orders
  - Damaged/Waste Logs

Reports
  - Sales Reports
  - Inventory Valuation
  - Top Selling Products
  - Low Stock Report

Settings
  - Users & Roles
  - Payment Gateways
  - Shipping
  - Store Settings
```

## Stock Locking Rule

During checkout:

1. Validate cart items against `InventoryStock.quantity - InventoryStock.reserved`.
2. Create `StockLock` rows with a short expiry, for example 10 minutes.
3. Increase `InventoryStock.reserved`.
4. On successful payment:
   - Deduct from `InventoryStock.quantity`.
   - Decrease `InventoryStock.reserved`.
   - Create `StockLog` with type `SOLD`.
   - Move order to `ORDER_PLACED`.
5. On payment failure/cancel/timeout:
   - Release lock.
   - Decrease `InventoryStock.reserved`.
   - Create `StockLog` with type `RELEASED`.

Redis should also store a lock key such as:

```text
stock-lock:{productId}:{variantId}:{warehouseId}:{cartId}
```

with the same expiry as the database `StockLock`.

## Production Notes

- Use transactions for checkout, payment confirmation, purchase order receive, returns, and stock adjustment.
- Every inventory change must write a `StockLog`.
- Product stock status is derived from available stock and low stock threshold.
- Payment webhooks must be idempotent by checking provider transaction/payment IDs.
- Admin roles should be split:
  - `ADMIN`: all permissions
  - `EDITOR`: landing CMS only
  - `INVENTORY_MANAGER`: products, stock, suppliers, purchase orders
  - `CUSTOMER`: customer account/order access only

