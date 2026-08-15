<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Obtener lista de productos activos
try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT p.*, c.nombre as categoria_nombre 
        FROM producto p
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
        ORDER BY p.id_producto DESC
    ");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    set_flash_message('error', 'Error al cargar los productos: ' . $e->getMessage());
    $productos = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Administrar Productos - Brostería Ceci</title>

   <!-- Font Awesome -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- Bootstrap CSS -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

   <!-- Estilos personalizados -->
   <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">

   <style>
      .product-img {
         width: 60px;
         height: 60px;
         object-fit: cover;
         border-radius: 5px;
         border: 1px solid #ddd;
      }
      
      .product-img-table {
         display: flex;
         justify-content: center;
         align-items: center;
      }
      
      .action-buttons {
         display: flex;
         gap: 5px;
      }

      .action-buttons .btn {
        padding: 0.25rem 0.5rem;  /* Reduce el padding */
        font-size: 0.75rem;       /* Reduce el tamaño de fuente */
        line-height: 1.2;         /* Ajusta el interlineado */
        min-width: 20px;          /* Establece un ancho mínimo */
    }

    .action-buttons .btn i {
        margin: 0;                /* Elimina márgenes de los íconos */
        font-size: 2rem;        /* Reduce tamaño de íconos */
    }
      
      .table-responsive {
         overflow-x: auto;
      }
      
      .table {
         background-color: white;
      }
   </style>
</head>

<body>
<?php include __DIR__ . '/../header.php' ?>

<section class="products">
   <div class="container mt-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
         <h1 class="heading">Productos</h1>
         <?php if (tiene_permiso('crear_producto')): ?>
    <a href="<?= APP_URL ?>/admin/productos/nuevo.php" class="btn btn-sm p-2" style="width: 34px; height: 34px;">
        <i class="fas fa-plus"></i>
    </a>
<?php endif; ?>
      </div>
        

      <?php if ($msg = get_flash_message('success')): ?>
         <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      
      <?php if ($msg = get_flash_message('error')): ?>
         <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>

      <div class="card shadow-sm">
         <div class="card-body">
            <div class="table-responsive">
               <table class="table table-hover">
                  <thead class="table-light">
                     <tr>
                        <th>ID</th>
                        <th>Imagen</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                     </tr>
                  </thead>
                  <tbody>
                     <?php if (empty($productos)): ?>
                        <tr>
                           <td colspan="7" class="text-center py-4">No hay productos registrados</td>
                        </tr>
                     <?php else: ?>
                        <?php foreach ($productos as $producto): ?>
                           <tr>
                              <td><?= htmlspecialchars($producto['id_producto']) ?></td>
                              <td class="product-img-table">
                                 <?php if (!empty($producto['imagen'])): ?>
                                    <img src="data:image/jpeg;base64,<?= base64_encode($producto['imagen']) ?>" 
                                         alt="<?= htmlspecialchars($producto['nombre']) ?>" 
                                         class="product-img">
                                 <?php else: ?>
                                    <img src="<?= APP_URL ?>/assets/images/default-product.jpg" 
                                         alt="Sin imagen" class="product-img">
                                 <?php endif; ?>
                              </td>
                              <td><?= htmlspecialchars($producto['nombre']) ?></td>
                              <td><?= htmlspecialchars($producto['categoria_nombre'] ?? 'Sin categoría') ?></td>
                              <td>S/ <?= number_format($producto['precio'], 2) ?></td>
                              <td><?= htmlspecialchars($producto['stock']) ?></td>
                              <td><?= htmlspecialchars($producto['estado']) ?></td>
                              <td>
                                 <div class="action-buttons">
                                    <a href="<?= APP_URL ?>/admin/productos/editar.php?id=<?= $producto['id_producto'] ?>" 
                                       class="btn btn-sm" title="Editar">
                                       <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= APP_URL ?>/admin/productos/eliminar.php?id=<?= $producto['id_producto'] ?>" 
                                       onclick="return confirm('¿Eliminar este producto?');" 
                                       class="btn btn-sm" title="Eliminar">
                                       <i class="fas fa-trash-alt"></i>
                                    </a>
                                 </div>
                              </td>
                           </tr>
                        <?php endforeach; ?>
                     <?php endif; ?>
                  </tbody>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>