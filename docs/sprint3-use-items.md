
# Sprint 3 - Uso de objetos



## Objetivo
Implementar el uso de objetos del inventario sobre los árboles del usuario, aplicando el efecto correspondiente y descontando una unidad del inventario.

## Endpoint

`POST /api/items/{item}/use`

Requiere autenticación mediante Sanctum.

## Datos de entrada

Se debe enviar el identificador del árbol sobre el que se utilizará el objeto.

Ejemplo:

```json
{
    "tree_id": 1
}
```

El identificador del objeto se envía en la URL.

## Funcionamiento

Actualmente se encuentra implementado el efecto `heal`:

1. Comprueba que el usuario esté autenticado.
2. Valida que el árbol exista.
3. Bloquea primero el registro del usuario.
4. Bloquea el árbol.
5. Comprueba que el árbol pertenezca al usuario.
6. Rechaza árboles con estado DEAD, MATURE o HARVESTED.
7. Bloquea el registro correspondiente del inventario.
8. Comprueba que exista al menos una unidad del objeto.
9. Comprueba que el efecto sea `heal`.
10. Rechaza el uso si la salud ya está en 100.
11. Aumenta la salud en 20 puntos, sin superar 100.
12. Descuenta una unidad del inventario.

Las modificaciones se realizan dentro de una misma transacción para evitar cambios parciales.

## Respuesta exitosa

Código HTTP: `200`

Ejemplo:

```json
{
    "message": "¡Objeto utilizado correctamente!",
    "effect": "heal",
    "health": 80,
    "remaining_quantity": 2
}
```

## Errores contemplados

| Código HTTP | Situación |
|---|---|
| 401 | Usuario no autenticado |
| 403 | El árbol pertenece a otro usuario |
| 409 | Árbol en estado no permitido |
| 409 | No hay unidades disponibles |
| 409 | La salud ya está al máximo |
| 422 | Tipo de efecto todavía no implementado |
| 422 | Datos de entrada inválidos |
| 422 | Objeto de curación con duración temporal |

## Pruebas

Archivo: `tests/Feature/UseItemTest.php`

Se comprueban diez escenarios:

- Uso exitoso de un objeto de curación.
- Uso sin existencias.
- Intento de uso sobre un árbol ajeno.
- Rechazo cuando la salud está al máximo.
- Límite máximo de salud de 100.
- Rechazo en árboles DEAD, MATURE y HARVESTED.
- Rechazo de usuarios no autenticados.
- Rechazo de efectos no implementados.
- Rechazo cuando la cantidad del inventario es cero.
- Rechazo de objetos de curación con duración temporal.

**Resultado:** 10 pruebas aprobadas y 30 assertions.