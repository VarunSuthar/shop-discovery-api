# 🏪 Shop Discovery API

A production-ready Laravel REST API for local shop discovery,
offers, and search — built with Laravel + Sanctum.

---

## 🚀 Features

- ✅ Auth System (Register, Login, Bearer Token)
- ✅ Shop System (Apply, Admin Approve/Reject)
- ✅ Items System (Add, Edit, Delete)
- ✅ Offers System (Create, Manage)
- ✅ Search System (Items, Shops, Offers)
- ✅ Location Features (Nearby Shops, City Filter)
- ✅ Reviews & Ratings (1-5 Stars)
- ✅ Favorites System (Shops & Offers)

---

## ⚙️ Requirements

- PHP >= 8.1
- Composer
- MySQL
- Laravel 10 or 11

---

## 📦 Installation

### 1. Clone the repository
```bash
git clone https://github.com/yourusername/shop-discovery-api.git
cd shop-discovery-api
```

### 2. Install dependencies
```bash
composer install
```

### 3. Setup environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure database
Open `.env` and set:

DB_DATABASE=shop_discovery
DB_USERNAME=root
DB_PASSWORD=

### 5. Run migrations
```bash
php artisan migrate
php artisan storage:link
```

### 6. Create admin user
```bash
php artisan tinker
```
```php
\App\Models\User::create([
    'name'     => 'Admin',
    'email'    => 'admin@shop.com',
    'password' => bcrypt('admin123'),
    'role'     => 'admin',
]);
```

### 7. Start server
```bash
php artisan serve
```

---

## 🔑 User Roles

| Role | Description |
|---|---|
| `user` | Normal user — browse, search, review |
| `shop_owner` | Can manage shop, items, offers |
| `admin` | Can approve/reject shops |

---

## 📡 API Endpoints

### Auth
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/auth/register` | No | Register |
| POST | `/api/auth/login` | No | Login |
| GET | `/api/auth/profile` | Yes | Get profile |
| POST | `/api/auth/update-location` | Yes | Update location |
| POST | `/api/auth/logout` | Yes | Logout |

### Shops
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/shops` | No | List approved shops |
| GET | `/api/shops/{id}` | No | Single shop |
| POST | `/api/shops/apply` | Yes | Apply for shop |
| GET | `/api/shops/my-shop` | Yes | My shop status |

### Items
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/shops/{shopId}/items` | No | List shop items |
| POST | `/api/items` | Yes | Add item |
| POST | `/api/items/{id}` | Yes | Update item |
| DELETE | `/api/items/{id}` | Yes | Delete item |

### Offers
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/offers` | No | List all offers |
| GET | `/api/offers/{id}` | No | Single offer |
| GET | `/api/shops/{shopId}/offers` | No | Shop offers |
| POST | `/api/offers` | Yes | Create offer |
| POST | `/api/offers/{id}` | Yes | Update offer |
| DELETE | `/api/offers/{id}` | Yes | Delete offer |

### Search
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/search?keyword=` | No | Search all |
| GET | `/api/search/suggestions?keyword=` | No | Suggestions |
| GET | `/api/search/popular` | No | Popular searches |
| GET | `/api/search/shops?keyword=` | No | Search shops |
| GET | `/api/search/items?keyword=` | No | Search items |

### Location
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/location/nearby-shops` | No | Nearby shops |
| GET | `/api/location/nearby-offers` | No | Nearby offers |
| GET | `/api/location/shops-by-city` | No | Shops by city |
| GET | `/api/location/cities` | No | Available cities |

### Reviews
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/shops/{shopId}/reviews` | No | List reviews |
| POST | `/api/shops/{shopId}/reviews` | Yes | Add review |
| GET | `/api/shops/{shopId}/my-review` | Yes | My review |
| DELETE | `/api/shops/{shopId}/reviews` | Yes | Delete review |

### Favorites
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/favorites/shops/{id}/toggle` | Yes | Toggle shop favorite |
| POST | `/api/favorites/offers/{id}/toggle` | Yes | Toggle offer favorite |
| GET | `/api/favorites/shops` | Yes | My favorite shops |
| GET | `/api/favorites/offers` | Yes | My favorite offers |

### Admin
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/admin/shops?status=pending` | Admin | List shops |
| POST | `/api/admin/shops/{id}/approve` | Admin | Approve shop |
| POST | `/api/admin/shops/{id}/reject` | Admin | Reject shop |

---

## 🔐 Authentication

All protected routes require Bearer Token in header:

Authorization: Bearer 3|ga95U8TrJOBDPFyDPhN5sKEuBDXTxaAJ69UHEh3c237f12f5

---

## 📍 Location Parameters

For nearby shops/offers:
latitude   : 23.0225
longitude  : 72.5714
radius     : 10 (km, default: 10, max: 100)

---

## 👨‍💻 Built With

- Laravel
- Laravel Sanctum
- MySQL
- Haversine Formula (location)