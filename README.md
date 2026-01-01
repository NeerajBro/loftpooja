# LoftPooja - Restaurant POS & Management System

A comprehensive Restaurant Point of Sale (POS) and Management System built with Laravel and React.js, similar to Petpooja.

## Tech Stack

- **Backend:** Laravel 12 (latest), REST API, JWT authentication
- **Frontend:** React.js with TypeScript, React Router, Context API
- **Database:** MySQL

## Features

### Authentication & Roles
- JWT-based authentication
- Role-based access control (Admin, Owner, Manager, Cashier)
- Secure login/logout

### Restaurant & Outlet Management
- Manage restaurants and multiple outlets
- Outlet-level tax and service charge settings

### Menu Management
- Categories and menu items
- Pricing, variants, add-ons
- Enable/disable menu items

### POS & Billing
- Dine-in, Takeaway, Delivery orders
- Kitchen Order Tickets (KOT)
- Discounts (flat / percentage)
- Payments: Cash, Card, UPI
- Printable bills & invoices

### Inventory Management
- Ingredients and stock units
- Auto stock deduction per order
- Low-stock alerts

### Orders & Reports
- Order status flow (pending → completed)
- Sales, tax, and item-wise reports
- CSV export

## Installation

### Prerequisites
- PHP >= 8.2
- Composer
- Node.js >= 18
- MySQL >= 8.0

### Backend Setup

1. Navigate to the backend directory:
```bash
cd backend
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure your `.env` file with database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=loftpooja
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

6. Run migrations:
```bash
php artisan migrate
```

7. Seed the database (optional):
```bash
php artisan db:seed
```

8. Start the Laravel development server:
```bash
php artisan serve
```

The backend API will be available at `http://localhost:8000`

### Frontend Setup

1. Navigate to the frontend directory:
```bash
cd backend/frontend
```

2. Install dependencies:
```bash
npm install
```

3. Create a `.env` file in the frontend directory:
```env
REACT_APP_API_URL=http://localhost:8000/api
```

4. Start the React development server:
```bash
npm start
```

The frontend will be available at `http://localhost:3000`

## API Endpoints

### Authentication
- `POST /api/v1/login` - Login
- `POST /api/v1/logout` - Logout
- `GET /api/v1/me` - Get current user

### Dashboard
- `GET /api/v1/dashboard` - Get dashboard statistics

### Orders
- `GET /api/v1/orders` - List orders
- `POST /api/v1/orders` - Create order
- `GET /api/v1/orders/{id}` - Get order details
- `PUT /api/v1/orders/{id}` - Update order
- `POST /api/v1/orders/{id}/complete` - Complete order
- `POST /api/v1/orders/{id}/cancel` - Cancel order

### Categories
- `GET /api/v1/categories` - List categories
- `POST /api/v1/categories` - Create category
- `GET /api/v1/categories/{id}` - Get category
- `PUT /api/v1/categories/{id}` - Update category
- `DELETE /api/v1/categories/{id}` - Delete category

### Menu Items
- `GET /api/v1/menu-items` - List menu items
- `POST /api/v1/menu-items` - Create menu item
- `GET /api/v1/menu-items/{id}` - Get menu item
- `PUT /api/v1/menu-items/{id}` - Update menu item
- `DELETE /api/v1/menu-items/{id}` - Delete menu item

### Inventory
- `GET /api/v1/inventory` - List inventory
- `GET /api/v1/inventory/low-stock` - Get low stock items

### Reports
- `GET /api/v1/reports/sales` - Sales report
- `GET /api/v1/reports/item-wise` - Item-wise report
- `GET /api/v1/reports/export` - Export reports

## Database Structure

The system includes the following main tables:
- `users` - User accounts with roles
- `roles` - User roles (Admin, Owner, Manager, Cashier)
- `restaurants` - Restaurant information
- `outlets` - Outlet/branch information
- `categories` - Menu categories
- `menu_items` - Menu items
- `variants` - Menu item variants (size, etc.)
- `ingredients` - Ingredients for inventory
- `inventory` - Stock levels
- `orders` - Orders
- `order_items` - Order line items
- `payments` - Payment records
- `taxes` - Tax configurations
- `addons` - Add-on items

## Default Credentials

After seeding, you can use these default credentials (if seeders are created):
- Email: admin@loftpooja.com
- Password: password

**Note:** Make sure to change default passwords in production!

## Development

### Backend
- Run tests: `php artisan test`
- Code style: `./vendor/bin/pint`

### Frontend
- Run tests: `npm test`
- Build for production: `npm run build`

## License

This project is open-sourced software licensed under the MIT license.

## Support

For issues and questions, please create an issue in the repository.

