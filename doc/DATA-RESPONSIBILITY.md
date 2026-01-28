# Responsabilidad de Datos
## Simple Donation System

**IMPORTANTE: Este es un borrador. Debe ser revisado por un abogado especializado antes de su uso.**

---

## RESUMEN EJECUTIVO

Este documento aclara **quién es responsable de qué datos** en relación con "Simple Donation System":

- ✅ **Desarrollador del Plugin**: Responsable de datos del comprador (al vender el plugin)
- ✅ **Propietario del Sitio**: Responsable de datos de donantes (al usar el plugin)
- ❌ **Desarrollador del Plugin**: NO tiene acceso ni responsabilidad sobre datos de donantes

---

## 1. DATOS DEL PLUGIN - DONANTES

### 1.1 El Plugin NO Almacena Datos de Donantes

**Hecho Importante:** El plugin "Simple Donation System" está diseñado para **NO almacenar datos personales de donantes** en sus propios sistemas o tablas.

### 1.2 Dónde se Almacenan los Datos de Donantes

Los datos de donantes se almacenan en:

| Dónde | Qué Almacena | Responsable |
|-------|--------------|-------------|
| **WooCommerce** | Órdenes, información de cliente, datos de pago | Propietario del sitio |
| **Base de Datos WordPress** | Datos almacenados por WooCommerce | Propietario del sitio |
| **Stripe/PayPal/etc.** | Datos de pago, información de transacciones | Procesador de pago |
| **Plugin Simple Donation System** | **NINGUNO** - Solo configuración técnica | N/A |

### 1.3 Responsabilidad del Propietario del Sitio

Si usted instala el plugin en su sitio, **usted es responsable** de:

✅ **Cumplimiento Legal:**
- Cumplir con GDPR (si tiene usuarios de la UE)
- Cumplir con CCPA (si tiene usuarios de California)
- Cumplir con otras leyes de protección de datos aplicables

✅ **Política de Privacidad:**
- Proporcionar política de privacidad clara a donantes
- Explicar qué datos se recopilan y cómo se usan
- Informar sobre procesadores de pago utilizados

✅ **Gestión de Datos:**
- Responder a solicitudes de derechos de datos (acceso, rectificación, eliminación)
- Gestionar consentimientos de donantes
- Mantener seguridad de datos almacenados

✅ **WooCommerce:**
- Gestionar datos almacenados por WooCommerce
- Configurar políticas de privacidad en WooCommerce
- Gestionar datos de órdenes según leyes aplicables

### 1.4 El Desarrollador NO es Responsable

El desarrollador del plugin **NO es responsable** de:

❌ Datos de donantes almacenados en su sitio
❌ Políticas de privacidad de su sitio
❌ Cumplimiento GDPR/CCPA de datos de donantes
❌ Gestión de solicitudes de derechos de datos de donantes
❌ Seguridad de datos almacenados en su base de datos
❌ Uso de datos por parte de procesadores de pago

**Razón Legal:** El desarrollador no tiene acceso, control ni conocimiento de datos de donantes. Estos datos son gestionados completamente por el propietario del sitio y sus sistemas (WooCommerce, procesadores de pago).

---

## 2. DATOS DEL COMPRADOR - VENTA DEL PLUGIN

### 2.1 Responsabilidad del Desarrollador

Cuando alguien **compra** el plugin, el desarrollador es responsable de:

✅ **Recopilación de Datos:**
- Información de compra (nombre, email, dirección de facturación si aplica)
- Información de pago (procesada por terceros, no almacenada completamente)
- Información de licencia (clave de licencia asociada)

✅ **Uso de Datos:**
- Procesar compra y generar clave de licencia
- Validar licencias activas
- Proporcionar soporte técnico
- Enviar actualizaciones importantes
- Cumplir con obligaciones legales (facturación, impuestos)

✅ **Protección de Datos:**
- Implementar medidas de seguridad
- Cumplir con GDPR/CCPA para datos del comprador
- Responder a solicitudes de derechos de datos del comprador
- Gestionar eliminación de datos cuando corresponda

### 2.2 Qué Datos se Recopilan del Comprador

#### Si Compra Directamente (Sitio del Desarrollador):

- ✅ Nombre
- ✅ Email
- ✅ Dirección de facturación (si aplica)
- ✅ Información de pago (procesada por Stripe/PayPal, no almacenada completamente)
- ✅ Tipo de licencia comprada
- ✅ Fecha de compra

#### Si Compra a través de Marketplace:

- ✅ Email (compartido por el marketplace)
- ✅ Tipo de licencia comprada
- ✅ Fecha de compra
- ❌ Información de pago (gestionada por el marketplace)
- ❌ Dirección completa (puede no estar disponible)

### 2.3 Almacenamiento de Datos del Comprador

- **Dónde**: Sistemas seguros del desarrollador
- **Quién tiene Acceso**: Solo personal autorizado
- **Retención**: Según obligaciones legales y período de licencia
- **Eliminación**: Según solicitud del comprador (excepto datos requeridos por ley)

---

## 3. DATOS DEL MARKETPLACE

### 3.1 Responsabilidad del Marketplace

Si el plugin se vende a través de un marketplace externo (CodeCanyon, Gumroad, etc.):

- **El Marketplace es responsable** de:
  - Recopilación de datos del comprador durante la compra
  - Procesamiento de pagos
  - Política de privacidad del marketplace
  - Cumplimiento GDPR/CCPA de datos recopilados por el marketplace

- **El Desarrollador recibe** información limitada:
  - Email del comprador (para enviar clave de licencia)
  - Tipo de licencia comprada
  - Fecha de compra

### 3.2 Responsabilidad Compartida

- **Marketplace**: Responsable de datos recopilados durante la compra
- **Desarrollador**: Responsable de datos del comprador recibidos del marketplace y uso del plugin

---

## 4. INFORMACIÓN TÉCNICA - VALIDACIÓN DE LICENCIA

### 4.1 Qué Información se Envía

Para validar licencias PRO, el plugin puede enviar:

- URL del sitio (para validar uso autorizado)
- Versión de WordPress
- Versión del plugin
- Versión de PHP
- Estado de la licencia

### 4.2 Qué NO se Envía

- ❌ Datos de donantes
- ❌ Información personal del propietario del sitio
- ❌ Datos de órdenes de WooCommerce
- ❌ Información de procesadores de pago
- ❌ Cualquier dato personal

### 4.3 Responsabilidad

- **Desarrollador**: Responsable de proteger información técnica enviada para validación
- **Propietario del Sitio**: Consiente envío de información técnica al activar licencia PRO

---

## 5. MATRIZ DE RESPONSABILIDADES

| Tipo de Dato | Dónde se Almacena | Responsable | Desarrollador Tiene Acceso |
|--------------|-------------------|-------------|---------------------------|
| **Datos de Donantes** | Base de datos del sitio (WooCommerce) | Propietario del sitio | ❌ NO |
| **Datos de Pago (Donantes)** | Procesadores de pago (Stripe, PayPal) | Procesador de pago | ❌ NO |
| **Datos del Comprador** | Sistemas del desarrollador | Desarrollador | ✅ SÍ |
| **Datos del Comprador (Marketplace)** | Marketplace + Desarrollador | Marketplace + Desarrollador | ✅ Limitado |
| **Información Técnica (Licencia)** | Servidores del desarrollador | Desarrollador | ✅ SÍ |
| **Configuración del Plugin** | Base de datos del sitio | Propietario del sitio | ❌ NO |

---

## 6. PROTECCIÓN LEGAL PARA EL DESARROLLADOR

### 6.1 En el EULA

El EULA debe incluir claramente:

- El desarrollador NO tiene acceso a datos de donantes
- El propietario del sitio es responsable de datos de donantes
- El desarrollador NO es responsable de cumplimiento GDPR/CCPA de datos de donantes

### 6.2 En la Política de Privacidad

La Política de Privacidad debe:

- Diferenciar claramente datos del comprador vs datos de donantes
- Explicar que el plugin NO almacena datos de donantes
- Establecer responsabilidades claras

### 6.3 En la Documentación

La documentación debe:

- Explicar que el propietario del sitio es responsable de políticas de privacidad
- Proporcionar guía sobre cómo gestionar datos de donantes
- Aclarar responsabilidades legales

---

## 7. RECOMENDACIONES PARA EL PROPIETARIO DEL SITIO

### 7.1 Si Instala el Plugin

Debe:

1. ✅ Revisar y actualizar su política de privacidad
2. ✅ Informar a donantes sobre qué datos se recopilan
3. ✅ Configurar políticas de privacidad en WooCommerce
4. ✅ Gestionar solicitudes de derechos de datos (GDPR/CCPA)
5. ✅ Asegurar que procesadores de pago cumplan con leyes aplicables
6. ✅ Implementar medidas de seguridad para datos almacenados

### 7.2 Consulta Legal

Se recomienda consultar con un abogado especializado en protección de datos para:
- Revisar políticas de privacidad
- Asegurar cumplimiento GDPR/CCPA
- Gestionar solicitudes de derechos de datos

---

## 8. RECOMENDACIONES PARA EL DESARROLLADOR

### 8.1 Protección Legal

1. ✅ Incluir cláusulas claras en EULA sobre responsabilidades
2. ✅ Mantener Política de Privacidad actualizada
3. ✅ Documentar claramente qué datos se recopilan y cuáles no
4. ✅ Implementar medidas de seguridad para datos del comprador
5. ✅ Cumplir con GDPR/CCPA para datos del comprador

### 8.2 Mejores Prácticas

1. ✅ NO recopilar datos innecesarios
2. ✅ Minimizar datos recopilados
3. ✅ Proteger datos del comprador con medidas de seguridad
4. ✅ Responder rápidamente a solicitudes de derechos de datos
5. ✅ Mantener registros de procesamiento de datos

---

## 9. CASOS ESPECÍFICOS

### 9.1 Solicitud de Derechos de Datos de un Donante

**Escenario:** Un donante solicita acceso a sus datos (GDPR).

**Respuesta:**
- El donante debe contactar al **propietario del sitio**
- El desarrollador NO tiene acceso a datos de donantes
- El propietario del sitio debe responder según GDPR

### 9.2 Solicitud de Derechos de Datos del Comprador

**Escenario:** Un comprador solicita eliminación de sus datos (GDPR).

**Respuesta:**
- El comprador debe contactar al **desarrollador**
- El desarrollador debe responder según GDPR
- Algunos datos pueden retenerse por obligaciones legales (facturación)

### 9.3 Violación de Datos

**Escenario:** Se produce una violación de datos.

**Responsabilidad:**
- **Datos de donantes**: Responsabilidad del propietario del sitio
- **Datos del comprador**: Responsabilidad del desarrollador
- **Datos del marketplace**: Responsabilidad del marketplace

---

## 10. CONTACTO

Para preguntas sobre responsabilidades de datos:

**Desarrollador:**
- Email: [EMAIL]
- Para: Preguntas sobre datos del comprador, validación de licencias

**Propietario del Sitio:**
- Debe contactar: Su propio abogado especializado en protección de datos
- Para: Preguntas sobre datos de donantes, cumplimiento GDPR/CCPA

---

**NOTA LEGAL:** Este documento es un borrador y debe ser revisado por un abogado especializado antes de su uso comercial. Las responsabilidades legales pueden variar según la jurisdicción.
