# ERD final

```mermaid
erDiagram
    USERS ||--o{ DOCUMENTS : crea
    USERS ||--o{ AI_EXTRACTION_LOGS : ejecuta
    USERS ||--o{ AUDIT_LOGS : registra
    DOCUMENT_CATEGORIES ||--o{ DOCUMENTS : clasifica
    DOCUMENTS ||--o{ AI_EXTRACTION_LOGS : produce
    DOCUMENTS o|--o{ AUDIT_LOGS : referencia

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        timestamp timestamps
    }
    DOCUMENT_CATEGORIES {
        bigint id PK
        varchar name
        text description
    }
    DOCUMENTS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        varchar documentCode
        varchar documentType
        text subject
        varchar sender
        varchar recipient
        date issueDate
        text keywords
        text summary
        longtext extractedText
        varchar filePath
        enum status
    }
    AI_EXTRACTION_LOGS {
        bigint id PK
        bigint document_id FK
        bigint user_id FK
        varchar modelUsed
        varchar extractionMethod
        json rawAiResponse
        json baselineData
        json groundTruthData
        decimal precision
        decimal recall
        decimal f1
        decimal characterErrorRate
        decimal wordErrorRate
    }
    AUDIT_LOGS {
        bigint id PK
        bigint document_id FK
        bigint user_id FK
        varchar action
        text details
        varchar ipAddress
    }
```
