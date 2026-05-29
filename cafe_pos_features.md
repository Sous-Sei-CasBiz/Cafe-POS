# Cafe POS System - Feature Breakdown
**Scope:** Beverage-Only, Paperless POS tailored for Cambodia  
**Tech Stack:** Laravel + Inertia.js (Vue/React)  

---

## 1. Authentication & Role Management
Secure access control tailored for fast-paced cafe environments.

* **Cashier PIN Login:** A numeric keypad screen (e.g., 4-digit PIN) allowing cashiers to log into their shift instantly without typing long passwords.
* **Role-Based Access Control (RBAC):**
  * **Cashier Role:** Access to the sales screen, cart management, modifier selection, and payment processing.
  * **Admin/Owner Role:** Full access to the backend dashboard to edit the menu, change prices, update exchange rates, and view revenue reports.

## 2. Menu & Drink Management (Admin Panel)
The backend hub where management controls the front-end catalog.

* **Category Management:** Create, edit, or delete drink categories (e.g., *Espresso, Milk Tea, Soda, Frappes*) to organize the UI.
* **Drink Catalog:** Add drinks with names, descriptions, and standard base prices in **USD**.
* **Availability Toggle (Stock Out):** A simple "Active/Inactive" switch. Toggling off a sold-out item (e.g., Matcha Latte) instantly removes it from the cashier's screen.
* **Drink Modifiers Setup:** Link specific customization options to drinks (e.g., attach a "Sweetness Level" modifier to Milk Teas, or an "Extra Shot" option to Coffees).

## 3. The Front-End POS Checkout Screen (Cashier View)
A lightning-fast Single Page Application (SPA) interface where cashiers process orders.

* **Category Tabs & Product Grid:** A clean grid of large, tap-friendly buttons showing the drinks, filterable by tapping category tabs at the top.
* **Interactive Modifier Modal:** Tapping a drink triggers a clean pop-up window to customize the item before it enters the cart:
  * *Size Selection:* Regular (+$0.00), Large (+$0.50).
  * *Sweetness Level:* 0%, 25%, 50%, 100%.
  * *Ice Level:* No Ice, Less Ice, Normal Ice.
  * *Add-ons:* Extra Shot (+$0.50), Boba/Jelly (+$0.30).
* **Live Cart Sidebar:** Displays the active order with quick-action buttons to increase/decrease item quantities or remove an item entirely.
* **Real-Time Dual Currency Calculator:** As items are added, the cart instantly calculates and displays the running total in **both** USD and KHR (e.g., `$3.50 / 14,350 KHR`) based on the active exchange rate.

## 4. Payment Processing (The Cash Out Flow)
Securely closes the order and handles complex local currency scenarios.

* **Payment Method Selector:** Prominent buttons to select the customer's choice: **Cash** or **KHQR**.
* **The Smart Cash Assistant:** * Captures the exact amount handed by the customer.
  * Handles mixed cash inputs and instantly calculates change.
  * *Example:* If the total is $2.50 and the customer hands over a $10 bill, the system instantly displays change options: `$7.50` or `30,750 KHR` or a standard split.
* **Dynamic KHQR (Bakong) Generator:** * Uses a JavaScript generator to convert the exact order data into a Bakong-compliant KHQR string.
  * Displays a crisp, scannable QR code directly on the screen.
  * A toggle allows generating the QR code in either USD or KHR based on the customer's banking app preference.
* **Success Screen:** Visual confirmation of successful payment, seamlessly resetting the cart to empty for the next customer.

## 5. Paperless Order History & Auditing
Provides a flawless digital trail to verify orders without physical receipts.

* **Live Order Log:** A searchable list of all completed orders for the day, detailing the time, items purchased, modifiers chosen, and the payment method used.
* **Void/Cancel Order Feature:** Allows admins (via PIN authorization) to "Void" a mistaken transaction. Voided orders are not deleted; they are flagged to ensure financial reports remain transparent and accurate.

## 6. End-of-Shift & Sales Analytics
Replaces the physical cash register tape and provides accurate digital accounting.

* **X-Report (Daily Snapshot):** A dashboard showing active daily stats: Total Sales, Total Transactions, and revenue breakdown by payment type (*Cash USD vs. Cash KHR vs. KHQR scans*).
* **Cash Drawer Balancing Tool:** At shift's end, the cashier inputs physical cash counts (USD and KHR). The system compares this to the digital log and highlights if the drawer is "Balanced", "Over", or "Short".

## 7. Global System Settings
* **Exchange Rate Configurator:** A dedicated input field for the owner to update the base exchange rate (e.g., updating from 4,100 KHR to 4,120 KHR). This update propagates instantly across the entire POS calculation logic.
