# Modèle de données de Miaro

```mermaid
erDiagram
    users {
        INTEGER id PK
        TEXT name
        TEXT email UK
        TEXT password_hash
        TEXT role "user, manager, admin ou NULL"
        INTEGER is_active "0 ou 1"
        TEXT created_at
        TEXT updated_at
    }
    customers {
        INTEGER id PK
        TEXT last_name
        TEXT first_name
        TEXT phone
        TEXT email
        TEXT address
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at "suppression logique"
    }
    animals {
        INTEGER id PK
        TEXT name
        TEXT species
        TEXT breed
        TEXT sex "M, F ou ?"
        TEXT birth_date
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at "suppression logique"
    }
    animal_owners {
        INTEGER animal_id PK, FK
        INTEGER customer_id PK, FK
        INTEGER is_primary "contact principal"
        TEXT since
        TEXT until "NULL = propriétaire actuel"
    }
    categories {
        INTEGER id PK
        TEXT name UK
    }
    products {
        INTEGER id PK
        INTEGER category_id FK
        TEXT name
        INTEGER unit_price "Ariary"
        INTEGER is_active
        TEXT deleted_at
    }
    orders {
        INTEGER id PK
        INTEGER customer_id FK "propriétaire qui paie"
        INTEGER created_by FK
        TEXT visit_date
        TEXT status "open, done, paid, cancelled"
        TEXT created_at
        TEXT updated_at
    }
    consultations {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER animal_id FK
        TEXT reason
        REAL weight_kg
        TEXT diagnosis
        TEXT treatment
        INTEGER diagnosed_by FK
        TEXT created_at
        TEXT updated_at
    }
    order_lines {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER consultation_id FK "NULL = vente seule"
        INTEGER product_id FK
        INTEGER quantity
        INTEGER unit_price "prix copié"
    }

    customers ||--o{ animal_owners : "possède"
    animals ||--|{ animal_owners : "appartient à"
    customers ||--o{ orders : "paie"
    users ||--o{ orders : "crée"
    orders ||--|{ consultations : "contient"
    animals ||--o{ consultations : "est examiné dans"
    users |o--o{ consultations : "diagnostique"
    orders ||--o{ order_lines : "facture"
    consultations |o--o{ order_lines : "rattache"
    categories ||--o{ products : "regroupe"
    products ||--o{ order_lines : "est facturé dans"
```