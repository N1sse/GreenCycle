
# Sprint 3 - Tree Harvest

## Descripción

Este módulo permite a los usuarios cosechar sus árboles cuando alcanzan el estado MATURE y recibir monedas como recompensa.

## Endpoint

**Método:** POST

**Ruta:** `/api/trees/{tree}/harvest`

**Autenticación:** Requiere autenticación mediante Laravel Sanctum (`auth:sanctum`).

## Reglas de negocio

1. El usuario solamente puede cosechar sus propios árboles.
2. El árbol debe encontrarse en estado `MATURE`.
3. Un árbol solamente puede cosecharse una vez.
4. La recompensa se obtiene del campo `harvest_reward` del tipo de semilla.
5. Al cosechar, se registra la fecha en `harvested_at`.
6. El estado del árbol cambia a `HARVESTED`.
7. Las monedas obtenidas se agregan al balance del usuario.
8. La operación se realiza dentro de una transacción de base de datos.

## Respuesta exitosa

**Código HTTP:** `200 OK`

Ejemplo:

```json
{
    "message": "¡Árbol cosechado correctamente!",
    "coins_earned": 50,
    "coins_balance": 150,
    "tree": {
        "id": 1,
        "status": "HARVESTED",
        "harvested_at": "2026-11-30T20:00:00.000000Z"
    }
}
```

## Respuestas de error

| Código | Descripción |
|---|---|
| 401 | Usuario no autenticado |
| 403 | El árbol pertenece a otro usuario |
| 404 | Árbol no encontrado |
| 409 | El árbol no está maduro |
| 409 | El árbol ya fue cosechado |

## Pruebas

Se implementaron pruebas automatizadas para verificar:

- Cosecha exitosa de un árbol maduro.
- Entrega correcta de monedas.
- Rechazo de árboles que no están maduros.
- Restricción de cosecha sobre árboles de otros usuarios.
- Prevención de una segunda cosecha del mismo árbol.

**Resultado:** 4 pruebas aprobadas y 11 verificaciones correctas.

## Pendiente de integración

Queda pendiente integrar el servicio `Once` y el mecanismo `action_key` para garantizar la idempotencia ante reintentos de solicitudes.
