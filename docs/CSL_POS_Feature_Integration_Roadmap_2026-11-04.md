# 📋 Reza Laravel POS - CSL-CRM-POS Feature Integration Roadmap
**Document ID:** `DOC-ROADMAP-20261104-01`  
**Date:** November 04, 2026  
**Status:** All five phases implemented (2026-12-30). Current status and remaining work: [PROJECT_PLAN.md](PROJECT_PLAN.md)  
**Target Platform:** Laravel 12.x / PHP 8.3+ / Tabler UI / MySQL  
**Author:** Antigravity AI Assistant & Engineering Team  

---

## 🎯 Executive Summary & Vision

This roadmap provides a phased, production-grade integration plan to incorporate the battle-tested retail features of **CSL-CRM-POS** (widely used in major computer and electronics markets across Bangladesh, such as IDB Bhaban and Multiplan Center) into our modern **Reza Laravel POS** architecture.

With the **Tabler UI** redesign already active, this roadmap systematically expands our system from a standard retail POS into an **Enterprise-Grade Electronics & Computer Hardware CRM/POS & RMA System**.

---

## 🏗️ Architectural Phase Breakdown

```mermaid
flowchart TD
    P1["Phase 1: Foundation & Credit Controls<br/>(Due Permission, Corporate Invoicing)"] --> P2["Phase 2: Serial / IMEI Tracking<br/>(Hardware Inflow, Barcode Scan, Itemized Serials)"]
    P2 --> P3["Phase 3: Warranty & RMA Management<br/>(Serial Lookup, Claims Intake, Vendor Dispatches)"]
    P3 --> P4["Phase 4: Stock Audit & Dead Capital Analytics<br/>('Money on Shelf', Physical Audit, Bulk Prices)"]
    P4 --> P5["Phase 5: Trade-In & Financial Exports<br/>(Exchange at Counter, Tally XML Export, Book Closing)"]
```

---

## 📌 Phase 1: Foundation, Customer Credit Controls & Corporate Invoicing
*Estimated Effort: 1 Sprint*  
*Objective: Eliminate unauthorized credit risks and support corporate B2B memos.*

### 1.1. Core Capabilities
1. **"Can Buy on Due" Strict Permission:**
   - Walk-in customers and unregistered clients cannot be given credit under any circumstances.
   - For regular customers, a toggle `can_buy_on_due` (Default: `false`) and a `credit_limit` must be verified at the POS checkout.
   - If an unapproved customer is selected and the cashier selects "Credit / Due" as a payment method, the checkout will block the sale and display a warning toast.
2. **Corporate Invoicing & Attention Metadata:**
   - Add fields to Customer profile: `company_name`, `bin_vat_no`, `nid_no`, and `contact_person`.
   - In POS Checkout modal: Optional "Attention To" input for enterprise/B2B tax memos.

### 1.2. Database Schema Changes
```sql
ALTER TABLE `customers` 
  ADD COLUMN `company_name` VARCHAR(191) NULL AFTER `name`,
  ADD COLUMN `bin_vat_no` VARCHAR(100) NULL AFTER `phone`,
  ADD COLUMN `nid_no` VARCHAR(100) NULL AFTER `bin_vat_no`,
  ADD COLUMN `can_buy_on_due` TINYINT(1) DEFAULT 0 AFTER `due_amount`,
  ADD COLUMN `credit_limit` DECIMAL(12, 2) DEFAULT 0.00 AFTER `can_buy_on_due`;

ALTER TABLE `orders`
  ADD COLUMN `attention_to` VARCHAR(191) NULL AFTER `customer_id`,
  ADD COLUMN `customer_bin` VARCHAR(100) NULL AFTER `attention_to`;
```

### 1.3. UI & Controller Touchpoints
- Update `CustomerController` (`store`, `update`, `index`) with validation rules.
- Update `resources/views/customers/index.blade.php` with Credit Allowed badge and limit badges.
- Update `resources/views/pos/index.blade.php` checkout modal validation logic.

---

## 📌 Phase 2: Serial & IMEI Number Tracking (Hardware Inflow/Outflow)
*Estimated Effort: 2 Sprints*  
*Objective: Guarantee end-to-end traceability for electronics components (Processors, RAM, SSDs, GPUs, Monitors, Phones).*

### 2.1. Core Capabilities
1. **Serial-Tracked Flag on Products:**
   - Mark specific products as `is_serial_tracked = true`.
2. **Stock Inward (Purchases / Goods In):**
   - When entering a stock purchase for a serial-tracked product with quantity 5, the UI displays 5 dynamic serial input slots (with bulk barcode scanning / textarea paste support).
   - Generates individual records in `product_serials`.
3. **Counter Billing (POS Sales Terminal):**
   - Scanning a serial barcode at the POS terminal immediately:
     - Identifies the specific product.
     - Adds the product to the active cart.
     - Attaches the specific serial number to the line item.
     - Prevents duplicate scanning of an already sold serial.
4. **Receipts & Invoices:**
   - Serial numbers are printed directly beneath each item row on 80mm thermal receipts and A4 official invoices.

### 2.2. Database Schema Changes
```sql
ALTER TABLE `products` 
  ADD COLUMN `is_serial_tracked` TINYINT(1) DEFAULT 0 AFTER `barcode_symbology`,
  ADD COLUMN `warranty_months` INT DEFAULT 0 AFTER `is_serial_tracked`;

CREATE TABLE `product_serials` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `serial_number` VARCHAR(191) NOT NULL UNIQUE,
  `purchase_id` BIGINT UNSIGNED NULL,
  `purchase_item_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `order_item_id` BIGINT UNSIGNED NULL,
  `status` ENUM('in_stock', 'sold', 'returned', 'under_warranty', 'damaged') DEFAULT 'in_stock',
  `sold_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`purchase_id`) REFERENCES `purchases`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL,
  INDEX `idx_serial_search` (`serial_number`)
);

ALTER TABLE `order_items`
  ADD COLUMN `product_serial_id` BIGINT UNSIGNED NULL AFTER `product_id`,
  ADD COLUMN `serial_number` VARCHAR(191) NULL AFTER `product_serial_id`;
```

---

## 📌 Phase 3: Complete Warranty & RMA Management System
*Estimated Effort: 2 Sprints*  
*Objective: Digital replacement for BMS warranty desk, claims tracking, and distributor service tracking.*

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    actor Cashier as Front Desk Cashier
    participant System as Reza POS (Warranty Engine)
    actor Service as Vendor / Importer Service Center

    Customer->>Cashier: Brings defective item with Serial No
    Cashier->>System: Search Serial in "Look it up"
    System-->>Cashier: Returns Invoice #, Sale Date, Remaining Warranty
    Cashier->>System: Create Warranty Claim (Intake Receipt)
    System-->>Customer: Prints 80mm Claim Slip with Barcode
    Cashier->>System: Dispatch batch to Distributor (With Suppliers)
    System->>Service: Item Sent with Waybill
    Service-->>Cashier: Repaired / Replacement Received
    Cashier->>System: Mark as Ready for Handover
    Customer->>Cashier: Shows Claim Slip, collects working unit
    Cashier->>System: Mark Claim as Delivered (Closes Ticket)
```

### 3.1. Sub-Modules & Tab Architecture
1. **Tab 1: Look It Up (`/warranty/lookup`):**
   - Instant search input (Barcodes, Serials, Invoice Number, or Customer Mobile).
   - Displays: Product Image, Invoice Date, Selling Price, Expire Date, Days Remaining (e.g. `245 days left` in green, or `Expired 12 days ago` in red).
   - One-click button: **"Initiate Warranty Claim"**.
2. **Tab 2: Store Claims (`/warranty/claims`):**
   - List of items currently held in-store awaiting inspection or vendor delivery.
   - Filter pills: `All Claims`, `Pending Dispatch`, `Here over 14 days` (flashing red alert), `Ready for Customer Pickup`.
   - Action: Print intake receipt with claim barcode, item condition notes, and problem description.
3. **Tab 3: With Suppliers (`/warranty/suppliers`):**
   - Dispatched items tracking per supplier (e.g., Smart Technologies, UCC, Star Tech, Global Brand).
   - Records supplier delivery date, reference challan, and supplier RMA ticket ID.
   - When received back: Record whether item was **Repaired**, **Replaced with New Serial**, or **Credit Note Issued**.

### 3.2. Database Schema Changes
```sql
CREATE TABLE `warranty_claims` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `claim_no` VARCHAR(50) NOT NULL UNIQUE,
  `order_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `product_serial_id` BIGINT UNSIGNED NULL,
  `serial_number` VARCHAR(191) NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `customer_name` VARCHAR(191) NOT NULL,
  `customer_phone` VARCHAR(50) NOT NULL,
  `problem_description` TEXT NOT NULL,
  `physical_condition` VARCHAR(255) NULL,
  `status` ENUM(
    'received_in_store',
    'sent_to_supplier',
    'received_from_supplier',
    'ready_for_delivery',
    'delivered_to_customer',
    'rejected'
  ) DEFAULT 'received_in_store',
  `supplier_id` BIGINT UNSIGNED NULL,
  `supplier_challan_no` VARCHAR(100) NULL,
  `sent_to_supplier_at` DATETIME NULL,
  `received_from_supplier_at` DATETIME NULL,
  `resolution_type` ENUM('repaired', 'replaced', 'refunded', 'rejected') NULL,
  `new_serial_number` VARCHAR(191) NULL,
  `delivered_at` DATETIME NULL,
  `received_by` BIGINT UNSIGNED NOT NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
  FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
  INDEX `idx_claim_status` (`status`)
);
```

---

## 📌 Phase 4: Stock Auditing, Dead Capital & Bulk Pricing
*Estimated Effort: 1.5 Sprints*  
*Objective: Keep store inventory accurate, prevent shrink/leakage, and surface dead stock.*

### 4.1. Core Capabilities
1. **"Money Sitting on a Shelf" (Dead Capital Analyzer):**
   - Identifies items that have had **zero sales in the last 60 / 90 / 120 days**.
   - Calculates **Locked-up Capital** = `Current Quantity × Unit Cost Price`.
   - Shows top slow-moving items with suggested clearance discount options.
2. **Physical Stock Count / Audit (`/stock/audit`):**
   - Enables stock auditing by category or rack.
   - Cashier/Storekeeper enters physical counted quantity.
   - One-click button **"Show me the differences"**:
     - Highlights Surpluses (Green) and Shortages (Red).
   - Generates official stock adjustment vouchers with mandatory audit reason (`damaged`, `counting_error`, `theft`, `expired`).
3. **Bulk Price Modifier (`/products/bulk-price`):**
   - Allows changing retail prices or profit margins across an entire category or brand in one action (e.g. `+5% on all Intel Processors`).

---

## 📌 Phase 5: Trade-In (Exchange) & Financial Closing
*Estimated Effort: 1 Sprint*  
*Objective: Customer hardware exchanges and standard accounting export integrations.*

### 5.1. Core Capabilities
1. **Counter Trade-In / Old Product Exchange:**
   - At POS Counter, toggle: `[+] Take something in exchange`.
   - Cashier inputs: Exchange Item Name, Agreed Valuation (৳), Serial No, and Customer ID.
   - The agreed valuation is subtracted from the Cart Payable Amount.
   - The exchanged item is automatically added to Inward Stock categorized under `Used / Trade-In Goods`.
2. **Accountant Month-End Book Closing:**
   - Financial month locking: Once an admin audits and "Closes the Books" for a month (e.g. October 2026), transactions prior to that date cannot be deleted or backdated.
3. **Tally XML Accounting Export:**
   - Exports day-book sales and purchases into standardized Tally XML for direct import into corporate Tally Prime accounting software.

---

## 📅 Roadmap Schedule & Milestones

| Milestone | Phase | Key Deliverables | Target Status |
| :--- | :--- | :--- | :--- |
| **M1** | Phase 1 | `can_buy_on_due`, Credit Limit, Corporate Attention fields | Done 2026-11-04 |
| **M2** | Phase 2 | Serial number migrations, barcode scan-to-cart, receipt serials | Done 2026-11-04 |
| **M3** | Phase 3 | Warranty Lookup, Store Claims Intake, Supplier Dispatches, 14-day alert | Done 2026-11-05 |
| **M4** | Phase 4 | "Money on shelf" report, Physical stock audit, Bulk price tool | Done 2026-11-05 |
| **M5** | Phase 5 | Trade-in exchange at counter, Month-end closing, Tally XML | Done 2026-12-30 (Tally import not yet tried in Tally itself) |

---

## 🛡️ Testing & Quality Assurance Strategy
1. **Feature Tests:**
   - `CustomerCreditPolicyTest`: Verify blocked credit for unapproved customers.
   - `ProductSerialTrackingTest`: Prevent duplicate serial entry and confirm serial deduction on sale.
   - `WarrantyClaimWorkflowTest`: Verify full cycle from intake to supplier and customer handover.
2. **UI & View Integrity:**
   - Verify all views compile strictly under Tabler UI standards with zero syntax errors.
3. **Print Layout Verification:**
   - Thermal 80mm & 58mm printer emulation for claim tickets and itemized serial invoices.

---

*Document generated and saved to `docs/CSL_POS_Feature_Integration_Roadmap_2026-11-04.md`.*

