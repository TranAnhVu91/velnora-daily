# C. ERD — VELNORA DAILY

> Cú pháp Mermaid `erDiagram`: `||--o{` = một-nhiều, `||--o|` = một-không-hoặc-một.
> Nhãn quan hệ là cột khóa ngoại ở bảng con. ERD tổng quan rút gọn thuộc tính
> (tổng quan tối đa 6 trường/bảng, từng module tối đa 10) để render được; đầy đủ trường ở `04-data-dictionary.md`.
> Quan hệ n-n đi qua bảng trung gian nên trong ERD hiện thành hai quan hệ 1-n.

## C.1. ERD tổng quan (47 bảng)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
    }
    customer_profiles {
        bigint id PK
        bigint user_id UK
        date date_of_birth
        varchar gender
        smallint height_cm
        decimal weight_kg
        bigint preferred_size_id FK
    }
    customer_addresses {
        bigint id PK
        bigint user_id FK
        varchar label
        varchar recipient_name
        varchar recipient_phone
        varchar province_code
        varchar province_name
    }
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        text description
        varchar image_path
        int sort_order
    }
    brands {
        bigint id PK
        varchar name UK
        varchar slug UK
        text description
        varchar logo_path
        boolean is_active
        int sort_order
    }
    collections {
        bigint id PK
        varchar name
        varchar slug UK
        varchar name_vi
        text description
        varchar image_path
        timestamp starts_at
    }
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
    }
    product_categories {
        bigint product_id FK
        bigint category_id FK
        boolean is_primary
    }
    collection_products {
        bigint collection_id FK
        bigint product_id FK
        int sort_order
    }
    product_images {
        bigint id PK
        bigint product_id FK
        bigint color_id FK
        varchar path
        varchar alt_text
        int sort_order
        boolean is_primary
    }
    colors {
        bigint id PK
        varchar name UK
        varchar slug UK
        char hex_code
        int sort_order
        boolean is_active
    }
    sizes {
        bigint id PK
        varchar name UK
        varchar slug UK
        int sort_order
        boolean is_active
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
    }
    warehouses {
        bigint id PK
        varchar name
        varchar code UK
        varchar address_line
        varchar province_name
        varchar phone
        boolean is_active
    }
    inventory {
        bigint id PK
        bigint product_variant_id FK
        bigint warehouse_id FK
        int quantity_on_hand
        int quantity_reserved
        int quantity_available
        int reorder_point
    }
    inventory_transactions {
        bigint id PK
        bigint inventory_id FK
        bigint warehouse_id FK
        bigint product_variant_id FK
        bigint order_id FK
        varchar type
        int quantity_delta
    }
    carts {
        bigint id PK
        bigint user_id FK
        varchar guest_token UK
        varchar status
        timestamp expires_at
        bigint converted_order_id FK
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_variant_id FK
        int quantity
    }
    wishlists {
        bigint id PK
        bigint user_id UK
        varchar name
    }
    wishlist_items {
        bigint id PK
        bigint wishlist_id FK
        bigint product_id FK
        bigint product_variant_id FK
        bigint variant_key UK
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint product_variant_id FK
        varchar product_name
        varchar variant_name
        varchar sku
    }
    order_addresses {
        bigint id PK
        bigint order_id FK
        varchar type
        varchar recipient_name
        varchar recipient_phone
        varchar province_name
        varchar district_name
    }
    order_status_histories {
        bigint id PK
        bigint order_id FK
        varchar from_status
        varchar to_status
        varchar note
        bigint changed_by FK
    }
    order_notes {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        text note
        boolean is_customer_visible
    }
    payment_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar gateway
        boolean is_active
        int sort_order
    }
    payments {
        bigint id PK
        bigint order_id FK
        bigint payment_method_id FK
        decimal amount
        char currency
        varchar status
        varchar gateway
    }
    payment_transactions {
        bigint id PK
        bigint payment_id FK
        varchar type
        varchar status
        decimal amount
        varchar gateway UK
        varchar gateway_transaction_id UK
    }
    refunds {
        bigint id PK
        bigint payment_id FK
        bigint order_id FK
        decimal amount
        varchar reason
        varchar status
        varchar gateway_refund_id UK
    }
    shipping_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar carrier
        decimal base_fee
        decimal free_shipping_threshold
    }
    shipments {
        bigint id PK
        bigint order_id FK
        bigint shipping_method_id FK
        bigint warehouse_id FK
        varchar tracking_code UK
        varchar carrier
        varchar status
    }
    shipment_histories {
        bigint id PK
        bigint shipment_id FK
        varchar status
        varchar location
        varchar note
        timestamp occurred_at
    }
    coupons {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar discount_type
        decimal discount_value
        decimal min_order_amount
    }
    coupon_usages {
        bigint id PK
        bigint coupon_id FK
        bigint order_id UK
        bigint user_id FK
        decimal discount_amount
    }
    product_promotions {
        bigint id PK
        bigint product_id FK
        bigint product_variant_id FK
        varchar name
        varchar discount_type
        decimal discount_value
        timestamp starts_at
    }
    roles {
        bigint id PK
        varchar name
        varchar guard_name
        varchar description
    }
    permissions {
        bigint id PK
        varchar name
        varchar guard_name
        varchar description
    }
    model_has_roles {
        bigint role_id FK
        varchar model_type
        bigint model_id FK
    }
    model_has_permissions {
        bigint permission_id FK
        varchar model_type
        bigint model_id FK
    }
    role_has_permissions {
        bigint role_id FK
        bigint permission_id FK
    }
    product_reviews {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        bigint order_id FK
        bigint order_item_id UK
        tinyint rating
        varchar title
    }
    product_review_images {
        bigint id PK
        bigint product_review_id FK
        varchar path
        int sort_order
    }
    banners {
        bigint id PK
        varchar title
        varchar subtitle
        varchar image_path
        varchar mobile_image_path
        varchar link_url
        varchar position
    }
    pages {
        bigint id PK
        varchar title
        varchar slug UK
        longtext content
        varchar status
        timestamp published_at
        varchar meta_title
    }
    newsletters {
        bigint id PK
        varchar email UK
        varchar status
        varchar source
        timestamp subscribed_at
        timestamp unsubscribed_at
        varchar confirmation_token UK
    }
    settings {
        bigint id PK
        varchar key UK
        text value
        varchar type
        varchar group
        varchar description
        boolean is_public
    }
    activity_logs {
        bigint id PK
        bigint actor_id FK
        varchar action
        varchar subject_type
        bigint subject_id FK
        varchar description
        json properties
    }
    users ||--o| customer_profiles : "user_id"
    users ||--o{ customer_addresses : "user_id"
    sizes ||--o{ customer_profiles : "preferred_size_id"
    categories ||--o{ categories : "parent_id"
    brands ||--o{ products : "brand_id"
    products ||--o{ product_categories : "product_id"
    categories ||--o{ product_categories : "category_id"
    collections ||--o{ collection_products : "collection_id"
    products ||--o{ collection_products : "product_id"
    products ||--o{ product_images : "product_id"
    colors ||--o{ product_images : "color_id"
    products ||--o{ product_variants : "product_id"
    colors ||--o{ product_variants : "color_id"
    sizes ||--o{ product_variants : "size_id"
    product_variants ||--o{ inventory : "product_variant_id"
    warehouses ||--o{ inventory : "warehouse_id"
    inventory ||--o{ inventory_transactions : "inventory_id"
    warehouses ||--o{ inventory_transactions : "warehouse_id"
    product_variants ||--o{ inventory_transactions : "product_variant_id"
    orders ||--o{ inventory_transactions : "order_id"
    users ||--o{ inventory_transactions : "created_by"
    users ||--o{ carts : "user_id"
    orders ||--o{ carts : "converted_order_id"
    carts ||--o{ cart_items : "cart_id"
    product_variants ||--o{ cart_items : "product_variant_id"
    users ||--o| wishlists : "user_id"
    wishlists ||--o{ wishlist_items : "wishlist_id"
    products ||--o{ wishlist_items : "product_id"
    product_variants ||--o{ wishlist_items : "product_variant_id"
    users ||--o{ orders : "user_id"
    coupons ||--o{ orders : "coupon_id"
    payment_methods ||--o{ orders : "payment_method_id"
    shipping_methods ||--o{ orders : "shipping_method_id"
    orders ||--o{ order_items : "order_id"
    products ||--o{ order_items : "product_id"
    product_variants ||--o{ order_items : "product_variant_id"
    orders ||--o{ order_addresses : "order_id"
    orders ||--o{ order_status_histories : "order_id"
    users ||--o{ order_status_histories : "changed_by"
    orders ||--o{ order_notes : "order_id"
    users ||--o{ order_notes : "user_id"
    orders ||--o{ payments : "order_id"
    payment_methods ||--o{ payments : "payment_method_id"
    payments ||--o{ payment_transactions : "payment_id"
    payments ||--o{ refunds : "payment_id"
    orders ||--o{ refunds : "order_id"
    users ||--o{ refunds : "processed_by"
    orders ||--o{ shipments : "order_id"
    shipping_methods ||--o{ shipments : "shipping_method_id"
    warehouses ||--o{ shipments : "warehouse_id"
    shipments ||--o{ shipment_histories : "shipment_id"
    coupons ||--o{ coupon_usages : "coupon_id"
    orders ||--o{ coupon_usages : "order_id"
    users ||--o{ coupon_usages : "user_id"
    products ||--o{ product_promotions : "product_id"
    product_variants ||--o{ product_promotions : "product_variant_id"
    roles ||--o{ model_has_roles : "role_id"
    permissions ||--o{ model_has_permissions : "permission_id"
    roles ||--o{ role_has_permissions : "role_id"
    permissions ||--o{ role_has_permissions : "permission_id"
    products ||--o{ product_reviews : "product_id"
    users ||--o{ product_reviews : "user_id"
    orders ||--o{ product_reviews : "order_id"
    order_items ||--o{ product_reviews : "order_item_id"
    product_reviews ||--o{ product_review_images : "product_review_id"
    users ||--o{ pages : "created_by"
    users ||--o{ settings : "updated_by"
    users ||--o{ activity_logs : "actor_id"
```

## C.2. ERD từng module

### 1. Identity & Customer

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    customer_profiles {
        bigint id PK
        bigint user_id UK
        date date_of_birth
        varchar gender
        smallint height_cm
        decimal weight_kg
        bigint preferred_size_id FK
        boolean marketing_opt_in
    }
    customer_addresses {
        bigint id PK
        bigint user_id FK
        varchar label
        varchar recipient_name
        varchar recipient_phone
        varchar province_code
        varchar province_name
        varchar district_name
        varchar ward_name
        varchar address_line
        varchar postal_code
    }
    sizes {
        bigint id PK
        varchar name UK
        varchar slug UK
        int sort_order
        boolean is_active
    }
    users ||--o| customer_profiles : "user_id"
    users ||--o{ customer_addresses : "user_id"
    sizes ||--o{ customer_profiles : "preferred_size_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `sizes`.

### 2. Catalog Taxonomy

```mermaid
erDiagram
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        text description
        varchar image_path
        int sort_order
        boolean is_active
        varchar meta_title
        varchar meta_description
    }
    brands {
        bigint id PK
        varchar name UK
        varchar slug UK
        text description
        varchar logo_path
        boolean is_active
        int sort_order
    }
    collections {
        bigint id PK
        varchar name
        varchar slug UK
        varchar name_vi
        text description
        varchar image_path
        timestamp starts_at
        timestamp ends_at
        boolean is_active
        int sort_order
        varchar meta_title
    }
    categories ||--o{ categories : "parent_id"
```

### 3. Product

```mermaid
erDiagram
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
        varchar material
        text care_instructions
        decimal price
        decimal compare_at_price
    }
    product_categories {
        bigint product_id FK
        bigint category_id FK
        boolean is_primary
    }
    collection_products {
        bigint collection_id FK
        bigint product_id FK
        int sort_order
    }
    product_images {
        bigint id PK
        bigint product_id FK
        bigint color_id FK
        varchar path
        varchar alt_text
        int sort_order
        boolean is_primary
    }
    colors {
        bigint id PK
        varchar name UK
        varchar slug UK
        char hex_code
        int sort_order
        boolean is_active
    }
    sizes {
        bigint id PK
        varchar name UK
        varchar slug UK
        int sort_order
        boolean is_active
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
        varchar barcode UK
        decimal price
        decimal compare_at_price
        decimal cost_price
    }
    brands {
        bigint id PK
        varchar name UK
        varchar slug UK
        text description
        varchar logo_path
        boolean is_active
        int sort_order
    }
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        text description
        varchar image_path
        int sort_order
        boolean is_active
        varchar meta_title
        varchar meta_description
    }
    collections {
        bigint id PK
        varchar name
        varchar slug UK
        varchar name_vi
        text description
        varchar image_path
        timestamp starts_at
        timestamp ends_at
        boolean is_active
        int sort_order
        varchar meta_title
    }
    brands ||--o{ products : "brand_id"
    products ||--o{ product_categories : "product_id"
    categories ||--o{ product_categories : "category_id"
    collections ||--o{ collection_products : "collection_id"
    products ||--o{ collection_products : "product_id"
    products ||--o{ product_images : "product_id"
    colors ||--o{ product_images : "color_id"
    products ||--o{ product_variants : "product_id"
    colors ||--o{ product_variants : "color_id"
    sizes ||--o{ product_variants : "size_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `brands`, `categories`, `collections`.

### 4. Inventory

```mermaid
erDiagram
    warehouses {
        bigint id PK
        varchar name
        varchar code UK
        varchar address_line
        varchar province_name
        varchar phone
        boolean is_active
        boolean is_default
    }
    inventory {
        bigint id PK
        bigint product_variant_id FK
        bigint warehouse_id FK
        int quantity_on_hand
        int quantity_reserved
        int quantity_available
        int reorder_point
        timestamp last_counted_at
    }
    inventory_transactions {
        bigint id PK
        bigint inventory_id FK
        bigint warehouse_id FK
        bigint product_variant_id FK
        bigint order_id FK
        varchar type
        int quantity_delta
        int reserved_delta
        int quantity_after
        int reserved_after
        varchar reference_type
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
        varchar barcode UK
        decimal price
        decimal compare_at_price
        decimal cost_price
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    product_variants ||--o{ inventory : "product_variant_id"
    warehouses ||--o{ inventory : "warehouse_id"
    inventory ||--o{ inventory_transactions : "inventory_id"
    warehouses ||--o{ inventory_transactions : "warehouse_id"
    product_variants ||--o{ inventory_transactions : "product_variant_id"
    orders ||--o{ inventory_transactions : "order_id"
    users ||--o{ inventory_transactions : "created_by"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `product_variants`, `orders`, `users`.

### 5. Cart & Wishlist

```mermaid
erDiagram
    carts {
        bigint id PK
        bigint user_id FK
        varchar guest_token UK
        varchar status
        timestamp expires_at
        bigint converted_order_id FK
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_variant_id FK
        int quantity
    }
    wishlists {
        bigint id PK
        bigint user_id UK
        varchar name
    }
    wishlist_items {
        bigint id PK
        bigint wishlist_id FK
        bigint product_id FK
        bigint product_variant_id FK
        bigint variant_key UK
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
        varchar barcode UK
        decimal price
        decimal compare_at_price
        decimal cost_price
    }
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
        varchar material
        text care_instructions
        decimal price
        decimal compare_at_price
    }
    users ||--o{ carts : "user_id"
    orders ||--o{ carts : "converted_order_id"
    carts ||--o{ cart_items : "cart_id"
    product_variants ||--o{ cart_items : "product_variant_id"
    users ||--o| wishlists : "user_id"
    wishlists ||--o{ wishlist_items : "wishlist_id"
    products ||--o{ wishlist_items : "product_id"
    product_variants ||--o{ wishlist_items : "product_variant_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `users`, `orders`, `product_variants`, `products`.

### 6. Order

```mermaid
erDiagram
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint product_variant_id FK
        varchar product_name
        varchar variant_name
        varchar sku
        varchar color_name
        varchar size_name
        varchar image_path
        decimal unit_price
    }
    order_addresses {
        bigint id PK
        bigint order_id FK
        varchar type
        varchar recipient_name
        varchar recipient_phone
        varchar province_name
        varchar district_name
        varchar ward_name
        varchar address_line
        varchar postal_code
    }
    order_status_histories {
        bigint id PK
        bigint order_id FK
        varchar from_status
        varchar to_status
        varchar note
        bigint changed_by FK
    }
    order_notes {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        text note
        boolean is_customer_visible
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    coupons {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar discount_type
        decimal discount_value
        decimal min_order_amount
        decimal max_discount_amount
        int usage_limit
        int usage_limit_per_user
        int used_count
    }
    payment_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar gateway
        boolean is_active
        int sort_order
        json config
    }
    shipping_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar carrier
        decimal base_fee
        decimal free_shipping_threshold
        smallint estimated_days_min
        smallint estimated_days_max
        boolean is_active
        int sort_order
    }
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
        varchar material
        text care_instructions
        decimal price
        decimal compare_at_price
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
        varchar barcode UK
        decimal price
        decimal compare_at_price
        decimal cost_price
    }
    users ||--o{ orders : "user_id"
    coupons ||--o{ orders : "coupon_id"
    payment_methods ||--o{ orders : "payment_method_id"
    shipping_methods ||--o{ orders : "shipping_method_id"
    orders ||--o{ order_items : "order_id"
    products ||--o{ order_items : "product_id"
    product_variants ||--o{ order_items : "product_variant_id"
    orders ||--o{ order_addresses : "order_id"
    orders ||--o{ order_status_histories : "order_id"
    users ||--o{ order_status_histories : "changed_by"
    orders ||--o{ order_notes : "order_id"
    users ||--o{ order_notes : "user_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `users`, `coupons`, `payment_methods`, `shipping_methods`, `products`, `product_variants`.

### 7. Payment

```mermaid
erDiagram
    payment_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar gateway
        boolean is_active
        int sort_order
        json config
    }
    payments {
        bigint id PK
        bigint order_id FK
        bigint payment_method_id FK
        decimal amount
        char currency
        varchar status
        varchar gateway
        varchar gateway_transaction_id UK
        timestamp paid_at
        timestamp expires_at
    }
    payment_transactions {
        bigint id PK
        bigint payment_id FK
        varchar type
        varchar status
        decimal amount
        varchar gateway UK
        varchar gateway_transaction_id UK
        varchar idempotency_key UK
        json raw_payload
        timestamp processed_at
    }
    refunds {
        bigint id PK
        bigint payment_id FK
        bigint order_id FK
        decimal amount
        varchar reason
        varchar status
        varchar gateway_refund_id UK
        bigint processed_by FK
        timestamp processed_at
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    orders ||--o{ payments : "order_id"
    payment_methods ||--o{ payments : "payment_method_id"
    payments ||--o{ payment_transactions : "payment_id"
    payments ||--o{ refunds : "payment_id"
    orders ||--o{ refunds : "order_id"
    users ||--o{ refunds : "processed_by"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `orders`, `users`.

### 8. Shipping

```mermaid
erDiagram
    shipping_methods {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar carrier
        decimal base_fee
        decimal free_shipping_threshold
        smallint estimated_days_min
        smallint estimated_days_max
        boolean is_active
        int sort_order
    }
    shipments {
        bigint id PK
        bigint order_id FK
        bigint shipping_method_id FK
        bigint warehouse_id FK
        varchar tracking_code UK
        varchar carrier
        varchar status
        decimal shipping_fee
        decimal cod_amount
        timestamp shipped_at
        timestamp delivered_at
    }
    shipment_histories {
        bigint id PK
        bigint shipment_id FK
        varchar status
        varchar location
        varchar note
        timestamp occurred_at
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    warehouses {
        bigint id PK
        varchar name
        varchar code UK
        varchar address_line
        varchar province_name
        varchar phone
        boolean is_active
        boolean is_default
    }
    orders ||--o{ shipments : "order_id"
    shipping_methods ||--o{ shipments : "shipping_method_id"
    warehouses ||--o{ shipments : "warehouse_id"
    shipments ||--o{ shipment_histories : "shipment_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `orders`, `warehouses`.

### 9. Promotion

```mermaid
erDiagram
    coupons {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar discount_type
        decimal discount_value
        decimal min_order_amount
        decimal max_discount_amount
        int usage_limit
        int usage_limit_per_user
        int used_count
    }
    coupon_usages {
        bigint id PK
        bigint coupon_id FK
        bigint order_id UK
        bigint user_id FK
        decimal discount_amount
    }
    product_promotions {
        bigint id PK
        bigint product_id FK
        bigint product_variant_id FK
        varchar name
        varchar discount_type
        decimal discount_value
        timestamp starts_at
        timestamp ends_at
        boolean is_active
        int priority
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
        varchar material
        text care_instructions
        decimal price
        decimal compare_at_price
    }
    product_variants {
        bigint id PK
        bigint product_id UK
        bigint color_id FK
        bigint size_id FK
        bigint color_key UK
        bigint size_key
        varchar sku UK
        varchar barcode UK
        decimal price
        decimal compare_at_price
        decimal cost_price
    }
    coupons ||--o{ coupon_usages : "coupon_id"
    orders ||--o{ coupon_usages : "order_id"
    users ||--o{ coupon_usages : "user_id"
    products ||--o{ product_promotions : "product_id"
    product_variants ||--o{ product_promotions : "product_variant_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `orders`, `users`, `products`, `product_variants`.

### 10. RBAC

```mermaid
erDiagram
    roles {
        bigint id PK
        varchar name
        varchar guard_name
        varchar description
    }
    permissions {
        bigint id PK
        varchar name
        varchar guard_name
        varchar description
    }
    model_has_roles {
        bigint role_id FK
        varchar model_type
        bigint model_id FK
    }
    model_has_permissions {
        bigint permission_id FK
        varchar model_type
        bigint model_id FK
    }
    role_has_permissions {
        bigint role_id FK
        bigint permission_id FK
    }
    roles ||--o{ model_has_roles : "role_id"
    permissions ||--o{ model_has_permissions : "permission_id"
    roles ||--o{ role_has_permissions : "role_id"
    permissions ||--o{ role_has_permissions : "permission_id"
```

### 11. Review

```mermaid
erDiagram
    product_reviews {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        bigint order_id FK
        bigint order_item_id UK
        tinyint rating
        varchar title
        text content
        varchar status
        boolean is_verified_purchase
        timestamp approved_at
    }
    product_review_images {
        bigint id PK
        bigint product_review_id FK
        varchar path
        int sort_order
    }
    products {
        bigint id PK
        bigint brand_id FK
        varchar name
        varchar slug UK
        varchar sku UK
        varchar short_description
        text description
        varchar material
        text care_instructions
        decimal price
        decimal compare_at_price
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint user_id FK
        bigint coupon_id FK
        varchar coupon_code
        bigint payment_method_id FK
        varchar payment_method_code
        bigint shipping_method_id FK
        varchar shipping_method_name
        varchar status
        varchar payment_status
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint product_variant_id FK
        varchar product_name
        varchar variant_name
        varchar sku
        varchar color_name
        varchar size_name
        varchar image_path
        decimal unit_price
    }
    products ||--o{ product_reviews : "product_id"
    users ||--o{ product_reviews : "user_id"
    orders ||--o{ product_reviews : "order_id"
    order_items ||--o{ product_reviews : "order_item_id"
    product_reviews ||--o{ product_review_images : "product_review_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `products`, `users`, `orders`, `order_items`.

### 12. Content

```mermaid
erDiagram
    banners {
        bigint id PK
        varchar title
        varchar subtitle
        varchar image_path
        varchar mobile_image_path
        varchar link_url
        varchar position
        timestamp starts_at
        timestamp ends_at
        boolean is_active
        int sort_order
    }
    pages {
        bigint id PK
        varchar title
        varchar slug UK
        longtext content
        varchar status
        timestamp published_at
        varchar meta_title
        varchar meta_description
        bigint created_by FK
    }
    newsletters {
        bigint id PK
        varchar email UK
        varchar status
        varchar source
        timestamp subscribed_at
        timestamp unsubscribed_at
        varchar confirmation_token UK
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    users ||--o{ pages : "created_by"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `users`.

### 13. System & Audit

```mermaid
erDiagram
    settings {
        bigint id PK
        varchar key UK
        text value
        varchar type
        varchar group
        varchar description
        boolean is_public
        bigint updated_by FK
    }
    activity_logs {
        bigint id PK
        bigint actor_id FK
        varchar action
        varchar subject_type
        bigint subject_id FK
        varchar description
        json properties
        varchar ip_address
        varchar user_agent
    }
    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar avatar_path
        varchar status
        timestamp last_login_at
        varchar remember_token
    }
    users ||--o{ settings : "updated_by"
    users ||--o{ activity_logs : "actor_id"
```

Bảng ngoài module được vẽ kèm để thấy khóa ngoại: `users`.

## C.3. Đọc ERD và kiểm chứng

- Mọi bảng con trong ERD đều có cột khóa ngoại tương ứng trong data dictionary;
  hành vi `onDelete` của từng quan hệ ở `05-relationships.md`.
- Quan hệ đa hình (`model_has_roles`, `model_has_permissions`,
  `activity_logs.subject_*`, `inventory_transactions.reference_*`) không có FK
  vật lý nên không vẽ đường nối phía model; chỉ vẽ phía roles/permissions.
- Cách kiểm tra cú pháp: trích mọi khối ```mermaid trong file này, kiểm tra
  cân bằng dấu ngoặc, tên thực thể/trường chỉ gồm chữ-số-gạch dưới, ký hiệu
  cardinality thuộc tập `||--o{`, `||--o|`; đồng thời đối chiếu 47 thực thể và
  68 quan hệ với data dictionary/relationships bằng script.
  Khi có Mermaid CLI/live editor, dán từng khối để render kiểm chứng trực quan.
