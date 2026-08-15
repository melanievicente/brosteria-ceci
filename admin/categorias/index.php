<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores


try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT * FROM categoria
    ");
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    set_flash_message('error', 'Error al cargar las categorias: ' . $e->getMessage());
    $categorias = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Administrar Categorias - Brostería Ceci</title>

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

<section class="categorias">
   <div class="container mt-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
         <h1 class="heading">Categorias</h1>
         <?php if (tiene_permiso('crear_categoria')): ?>
    <a href="<?= APP_URL ?>/admin/categorias/nuevo.php" class="btn btn-sm p-2" style="width: 34px; height: 34px;">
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
                        <th>Descripcion</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                     </tr>
                  </thead>
                  <tbody>
                     <?php if (empty($categorias)): ?>
                        <tr>
                           <td colspan="7" class="text-center py-4">No hay categorias registradas</td>
                        </tr>
                     <?php else: ?>
                        <?php foreach ($categorias as $categoria): ?>
                           <tr>
                              <td><?= htmlspecialchars($categoria['id_categoria']) ?></td>
                              <td class="product-img-table">
                                 <?php if (!empty($categoria['imagen'])): ?>
                                    <img src="data:image/jpeg;base64,<?= base64_encode($categoria['imagen']) ?>" 
                                         alt="<?= htmlspecialchars($categoria['nombre']) ?>" 
                                         class="product-img">
                                 <?php else: ?>
                                    <img src="<?= APP_URL ?>/assets/images/default-categoria.jpg" 
                                         alt="Sin imagen" class="categoria-img">
                                 <?php endif; ?>
                              </td>
                              <td><?= htmlspecialchars($categoria['nombre']) ?></td>
                              <td><?= htmlspecialchars($categoria['descripcion']) ?></td>
                              <td><?= htmlspecialchars($categoria['estado']) ?></td>
                              <td>
                                 <div class="action-buttons">
                                    <a href="<?= APP_URL ?>/admin/categorias/editar.php?id=<?= $categoria['id_categoria'] ?>" 
                                       class="btn btn-sm" title="Editar">
                                       <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= APP_URL ?>/admin/categorias/eliminar.php?id=<?= $categoria['id_categoria'] ?>" 
                                       onclick="return confirm('¿Eliminar esta categoria?');" 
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