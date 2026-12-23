# API REST

Base: `/api/v1`

## GET /documents

Lista documentos validados.

- Respuesta `200`
- Límite: 60 solicitudes por minuto
- Respuesta `429` al superar el límite

## GET /documents/{id}

Obtiene un documento validado.

- `200`: encontrado
- `404`: inexistente o no validado
- `429`: límite superado

## Ejemplo

```bash
curl http://127.0.0.1:8000/api/v1/documents
```

```json
{
  "status": "success",
  "count": 1,
  "data": []
}
```
