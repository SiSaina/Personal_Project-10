/* Project 10: final schema from the current Laravel migrations.
   Run the entire script in SSMS. Creates a separate, empty diagram database.
   No seed data is included. This is NOT a Laravel database migration script:
   the migrations tracker stays empty; do not run artisan migrate against it.
   SQL Server adaptations: unsigned integers use INT; text uses NVARCHAR(MAX);
   timestamps use DATETIME2. Foreign keys use NO ACTION to avoid SQL Server's
   multiple-cascade-path restriction. Laravel's cascade/set-null behavior is
   therefore not reproduced in this diagram-only database.
   sessions.user_id, orders.coupon_code and polymorphic tokenable columns
   deliberately have no foreign keys, matching the migrations.
*/
USE [master];
GO
IF DB_ID(N'Project10_Diagram') IS NULL
    EXEC(N'CREATE DATABASE [Project10_Diagram]');
GO
USE [Project10_Diagram];
GO
SET XACT_ABORT ON;
IF EXISTS (SELECT 1 FROM sys.tables WHERE is_ms_shipped = 0)
    THROW 50001, 'Database is not empty. No existing tables will be overwritten.', 1;

BEGIN TRY
BEGIN TRANSACTION;

CREATE TABLE dbo.roles (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    role_type NVARCHAR(255) NOT NULL UNIQUE
);
CREATE TABLE dbo.categories (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    name NVARCHAR(255) NOT NULL UNIQUE
);
CREATE TABLE dbo.users (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    name NVARCHAR(255) NOT NULL,
    email NVARCHAR(255) NOT NULL UNIQUE,
    email_verified_at DATETIME2 NULL,
    password NVARCHAR(255) NOT NULL,
    phone NVARCHAR(255) NULL,
    image_url NVARCHAR(255) NULL,
    role_id BIGINT NULL,
    remember_token NVARCHAR(100) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_users_roles FOREIGN KEY (role_id) REFERENCES dbo.roles(id)
);
CREATE TABLE dbo.products (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    category_id BIGINT NOT NULL,
    name NVARCHAR(255) NOT NULL,
    description NVARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    offer_price DECIMAL(10,2) NOT NULL,
    date DATE NOT NULL,
    stock_quantity INT NOT NULL DEFAULT (100),
    CONSTRAINT FK_products_categories FOREIGN KEY (category_id) REFERENCES dbo.categories(id)
);
CREATE TABLE dbo.images (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    product_id BIGINT NOT NULL,
    url NVARCHAR(255) NOT NULL,
    CONSTRAINT FK_images_products FOREIGN KEY (product_id) REFERENCES dbo.products(id)
);
CREATE TABLE dbo.addresses (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NOT NULL,
    full_name NVARCHAR(255) NOT NULL,
    postal_code NVARCHAR(255) NOT NULL,
    street_name NVARCHAR(255) NOT NULL,
    suburb NVARCHAR(255) NOT NULL,
    city NVARCHAR(255) NOT NULL,
    country NVARCHAR(255) NOT NULL,
    CONSTRAINT FK_addresses_users FOREIGN KEY (user_id) REFERENCES dbo.users(id)
);
CREATE TABLE dbo.coupons (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    code NVARCHAR(255) NOT NULL UNIQUE,
    percent_off TINYINT NOT NULL,
    active BIT NOT NULL DEFAULT (1),
    expires_at DATETIME2 NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL
);
CREATE TABLE dbo.orders (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NOT NULL,
    address_id BIGINT NULL,
    status NVARCHAR(255) NOT NULL DEFAULT (N'pending'),
    subtotal DECIMAL(12,2) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    placed_at DATETIME2 NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    payment_status NVARCHAR(255) NOT NULL DEFAULT (N'unpaid'),
    payment_method NVARCHAR(255) NOT NULL DEFAULT (N'manual'),
    fulfillment_status NVARCHAR(255) NOT NULL DEFAULT (N'unfulfilled'),
    coupon_code NVARCHAR(255) NULL,
    discount_total DECIMAL(12,2) NOT NULL DEFAULT (0),
    inventory_restored_at DATETIME2 NULL,
    shipped_at DATETIME2 NULL,
    delivered_at DATETIME2 NULL,
    CONSTRAINT FK_orders_users FOREIGN KEY (user_id) REFERENCES dbo.users(id),
    CONSTRAINT FK_orders_addresses FOREIGN KEY (address_id) REFERENCES dbo.addresses(id)
);
CREATE TABLE dbo.order_items (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    order_id BIGINT NOT NULL,
    product_id BIGINT NULL,
    product_name NVARCHAR(255) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    CONSTRAINT FK_order_items_orders FOREIGN KEY (order_id) REFERENCES dbo.orders(id),
    CONSTRAINT FK_order_items_products FOREIGN KEY (product_id) REFERENCES dbo.products(id)
);
CREATE TABLE dbo.reviews (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NOT NULL,
    product_id BIGINT NOT NULL,
    rating TINYINT NOT NULL,
    comment NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_reviews_user_product UNIQUE (user_id, product_id),
    CONSTRAINT FK_reviews_users FOREIGN KEY (user_id) REFERENCES dbo.users(id),
    CONSTRAINT FK_reviews_products FOREIGN KEY (product_id) REFERENCES dbo.products(id)
);
CREATE TABLE dbo.wishlists (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NOT NULL,
    product_id BIGINT NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_wishlists_user_product UNIQUE (user_id, product_id),
    CONSTRAINT FK_wishlists_users FOREIGN KEY (user_id) REFERENCES dbo.users(id),
    CONSTRAINT FK_wishlists_products FOREIGN KEY (product_id) REFERENCES dbo.products(id)
);

-- Laravel infrastructure: usually unnecessary in a business ER diagram.
CREATE TABLE dbo.migrations (
    id INT IDENTITY(1,1) PRIMARY KEY,
    migration NVARCHAR(255) NOT NULL,
    batch INT NOT NULL
);
CREATE TABLE dbo.password_reset_tokens (
    email NVARCHAR(255) NOT NULL PRIMARY KEY,
    token NVARCHAR(255) NOT NULL,
    created_at DATETIME2 NULL
);
CREATE TABLE dbo.sessions (
    id NVARCHAR(255) NOT NULL PRIMARY KEY,
    user_id BIGINT NULL,
    ip_address NVARCHAR(45) NULL,
    user_agent NVARCHAR(MAX) NULL,
    payload NVARCHAR(MAX) NOT NULL,
    last_activity INT NOT NULL
);
CREATE INDEX IX_sessions_user_id ON dbo.sessions(user_id);
CREATE INDEX IX_sessions_last_activity ON dbo.sessions(last_activity);
CREATE TABLE dbo.personal_access_tokens (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    tokenable_type NVARCHAR(255) NOT NULL,
    tokenable_id BIGINT NOT NULL,
    name NVARCHAR(255) NOT NULL,
    token NVARCHAR(64) NOT NULL UNIQUE,
    abilities NVARCHAR(MAX) NULL,
    last_used_at DATETIME2 NULL,
    expires_at DATETIME2 NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL
);
CREATE INDEX IX_personal_access_tokens_tokenable
    ON dbo.personal_access_tokens(tokenable_type, tokenable_id);
CREATE TABLE dbo.cache (
    [key] NVARCHAR(255) NOT NULL PRIMARY KEY,
    value NVARCHAR(MAX) NOT NULL,
    expiration INT NOT NULL
);
CREATE TABLE dbo.cache_locks (
    [key] NVARCHAR(255) NOT NULL PRIMARY KEY,
    owner NVARCHAR(255) NOT NULL,
    expiration INT NOT NULL
);
CREATE TABLE dbo.jobs (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    queue NVARCHAR(255) NOT NULL,
    payload NVARCHAR(MAX) NOT NULL,
    attempts TINYINT NOT NULL,
    reserved_at INT NULL,
    available_at INT NOT NULL,
    created_at INT NOT NULL
);
CREATE INDEX IX_jobs_queue ON dbo.jobs(queue);
CREATE TABLE dbo.job_batches (
    id NVARCHAR(255) NOT NULL PRIMARY KEY,
    name NVARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids NVARCHAR(MAX) NOT NULL,
    options NVARCHAR(MAX) NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL
);
CREATE TABLE dbo.failed_jobs (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    uuid NVARCHAR(255) NOT NULL UNIQUE,
    connection NVARCHAR(MAX) NOT NULL,
    queue NVARCHAR(MAX) NOT NULL,
    payload NVARCHAR(MAX) NOT NULL,
    exception NVARCHAR(MAX) NOT NULL,
    failed_at DATETIME2 NOT NULL DEFAULT (SYSDATETIME())
);

COMMIT TRANSACTION;
PRINT 'Project10_Diagram created: 11 business tables and 9 Laravel infrastructure tables.';
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
