# Cafe POS Codebase Analysis
**Date:** June 5, 2026  
**Project:** Cafe POS System - Beverage-Only, Paperless POS  
**Framework Stack:** Laravel 12 + Vue 3 + Inertia.js + TypeScript

---

## 1. Project Structure Overview

### Directory Structure
```
D:\Projects\Cafe POS\cafe_pos/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/MenuController.php
│   │   │   ├── POSController.php
│   │   │   ├── OrderController.php
│   │   │   └── Auth/
│   │   ├── Middleware/
│   │   │   ├── HandleInertiaRequests.php
│   │   │   └── EnsureUserHasRole.php
│   │   └── Requests/
│   │       ├── Auth/LoginRequest.php
│   │       └── Settings/ProfileUpdateRequest.php
│   ├── Models/
│   │   ├── Product.php
│   │   ├── Category.php
│   │   ├── Modifier.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   └── User.php
│   └── Providers/
├── config/
│   ├── filesystems.php (Storage configuration)
│   ├── auth.php
│   └── database.php
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── js/
│   │   ├── pages/
│   │   │   ├── Admin/Menu/Index.vue
│   │   │   ├── POS/Index.vue
│   │   │   └── ...
│   │   ├── components/
│   │   │   └── ui/ (Radix Vue components)
│   │   └── app.ts
│   └── css/
├── routes/
│   ├── web.php
│   └── auth.php
├── public/
├── storage/
│   ├── app/
│   │   ├── private/
│   │   └── public/
│   └── logs/
└── vendor/
```

### Key Technology Stack
- **Backend:** Laravel 12 with PHP 8.2+
- **Frontend:** Vue 3 with TypeScript
- **SSR Framework:** Inertia.js (Vue 3 adapter)
- **Build Tool:** Vite 6.0.3
- **Styling:** Tailwind CSS 3.4.1 with @tailwindcss/forms
- **UI Components:** Radix Vue 1.9.11
- **Icons:** lucide-vue-next 0.468.0
- **Form Library:** Inertia useForm (built-in)
- **Database:** SQLite (development) with support for PostgreSQL/MySQL
- **Testing:** Pest PHP 3.8 with Laravel plugin

---

## 2. Product Model & Database Schema

### Product Model Structure
**File:** `app/Models/Product.php`

```php
class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'base_price_usd',
        'description',
        'image_url',        // <-- Currently stores URL path as string
        'is_active',
    ];

    protected $casts = [
        'base_price_usd' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    public function modifiers(): BelongsToMany
}
```

### Product Table Schema
**File:** `database/migrations/2026_05_29_043813_create_products_table.php`

| Column | Type | Nullable | Notes |
|--------|------|----------|-------|
| id | BigInt (PK) | No | Auto-increment |
| category_id | BigInt (FK) | No | References categories.id (cascade on update, restrict on delete) |
| name | String | No | Product name (e.g., "Iced Latte") |
| base_price_usd | Decimal(8,2) | No | Price in USD with 2 decimal places |
| image_url | String | **Yes** | **Current field: stores URL path** |
| is_active | Boolean | No | Default: true |
| created_at | Timestamp | No | |
| updated_at | Timestamp | No | |

### Additional Product Fields (Migration 2026_05_29_095322)
- **description** (Text, Nullable): Added in separate migration after initial table creation

### Current Image URL Usage
The system currently stores image URLs as **relative paths** (e.g., `'menu/iced-latte.png'`):
```php
// From MenuCatalogSeeder.php
$product->create([
    'name' => 'Iced Latte',
    'image_url' => 'menu/iced-latte.png',
    // ...
]);
```

**Rendered as:** `<img :src="product.image_url" :alt="product.name" />`

### Key Observations
1. **No thumbnail field exists** - Only `image_url` for single image storage
2. **No file upload capability** - Currently, only seeded static paths
3. **Image path is relative** - Used directly as src in `<img>` tags
4. **Database constraint:** `image_url` is String type, nullable - suitable for URLs

---

## 3. File Upload & Storage Patterns

### Current Storage Configuration
**File:** `config/filesystems.php`

```php
'default' => env('FILESYSTEM_DISK', 'local'),

'disks' => [
    'local' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'serve' => true,
        'throw' => false,
    ],
    
    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',  // Accessible via /storage URL
        'visibility' => 'public',
    ],
    
    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION'),
        'bucket' => env('AWS_BUCKET'),
        // ... S3 configuration
    ],
]
```

### Storage Directory Structure
```
storage/
├── app/
│   ├── private/       (Private files - not publicly accessible)
│   └── public/        (Public files - accessible via /storage)
├── logs/
└── bootstrap/
```

### File Symbolic Link
**Configured in filesystems.php:**
```php
'links' => [
    public_path('storage') => storage_path('app/public'),
]
```
**Command to create link:** `php artisan storage:link`

**Result:** Files in `storage/app/public/` are accessible at `/storage/{filename}`

### Existing Upload Patterns in Codebase
**Finding:** NO existing file upload implementation found

- `MenuController::store()` - Validates form data but **does NOT handle file uploads**
- `MenuController::update()` - Updates product but **no image upload field**
- Frontend `Admin/Menu/Index.vue` - **No file input field** in the product form

**Currently:** Image URLs are hardcoded in seeders only

---

## 4. Form Handling: Inertia.js + Vue 3

### Inertia.js Integration
**Library:** `@inertiajs/vue3` v2.0.0-beta.3

**Entry Point:** `resources/js/app.ts`

**Middleware:** `app/Http/Middleware/HandleInertiaRequests.php`
- Configures root template: `app` (Blade template)
- Shares global props (auth, flash messages, app name, quote)
- Handles asset versioning

### Form Usage Pattern in Admin Menu
**File:** `resources/js/pages/Admin/Menu/Index.vue`

```typescript
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    id: null,
    name: '',
    category_id: '',
    base_price_usd: '',
    description: '',
    modifier_ids: [],  // Array for many-to-many
});

const submitProduct = () => {
    if (editingProduct.value) {
        form.put(route('admin.menu.products.update', form.id), {
            onSuccess: () => { /* reset form */ },
        });
    } else {
        form.post(route('admin.menu.products.store'), {
            onSuccess: () => { /* reset form */ },
        });
    }
};
```

### Form Features
- **Automatic CSRF Protection:** Inertia handles X-CSRF-TOKEN headers
- **Error Handling:** `form.errors` object maps field names to error messages
- **Processing State:** `form.processing` - true while request is pending
- **Defaults & Reset:** `form.defaults()` and `form.reset()` methods
- **FormData Support:** Inertia can send files via FormData when needed

### Frontend Validation Display
```vue
<input v-model="form.name" type="text" />
<p v-if="form.errors.name" class="text-xs font-medium text-rose-600">
    {{ form.errors.name }}
</p>
```

---

## 5. Request Validation Pattern

### FormRequest Classes
**Location:** `app/Http/Requests/`

**Example Pattern:** `app/Http/Requests/Auth/LoginRequest.php`

```php
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;  // or check user permissions
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }
    
    // Optional: custom messages
    // public function messages(): array { ... }
}
```

### Controller Usage Pattern
**File:** `app/Http/Controllers/Admin/MenuController.php`

```php
public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'category_id' => ['required', 'integer', 'exists:categories,id'],
        'base_
