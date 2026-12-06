<?php
declare(strict_types=1);

// 1. استدعاء ملف الاتصال بقاعدة البيانات )
require_once __DIR__ . '/../../src/db.php';
// 2. تحديد نوع الرد (JSON) عشان المتصفح والاختبارات تفهمه
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// قراءة البيانات المرسلة من الواجهة 
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    // 3. الاتصال بقاعدة البيانات
    $pdo = db(); 

    // ==========================================
    // GET: جلب البيانات
    // ==========================================
    if ($method === 'GET') {
        if ($id !== null) {
            // جلب منتج واحد بالـ ID
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product) {
                // تحويل الأرقام إلى أرقام حقيقية بدل النصوص
                $product['id'] = (int)$product['id'];
                $product['price'] = (float)$product['price'];
                $product['stock'] = (int)$product['stock'];
                http_response_code(200);
                echo json_encode($product);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
            }
        } else {
            // جلب كل المنتجات
            $stmt = $pdo->query("SELECT * FROM products");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($products as &$p) {
                $p['id'] = (int)$p['id'];
                $p['price'] = (float)$p['price'];
                $p['stock'] = (int)$p['stock'];
            }
            http_response_code(200);
            echo json_encode($products);
        }
        exit;
    }

    // ==========================================
    // POST: إضافة منتج جديد
    // ==========================================
    if ($method === 'POST') {
        $errors = [];
        
        // التحقق من صحة البيانات (Validation)
        if (!isset($input['name']) || trim($input['name']) === '' || mb_strlen($input['name']) > 100) {
            $errors['name'] = 'Name is required and must be 1-100 characters.';
        }
        if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
            $errors['price'] = 'Price is required and must be a number >= 0.';
        }
        
        $stock = isset($input['stock']) ? $input['stock'] : 0;
        if (!is_numeric($stock) || $stock < 0 || floor($stock) != $stock) {
            $errors['stock'] = 'Stock must be an integer >= 0.';
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['error' => 'validation', 'fields' => $errors]);
            exit;
        }

        // الإدخال باستخدام Prepared Statements
        $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
        $stmt->execute([trim($input['name']), $input['price'], $stock]);
        
        $newId = (int)$pdo->lastInsertId();

        // إرجاع البيانات الجديدة مع كود 201
        http_response_code(201);
        echo json_encode([
            'id' => $newId,
            'name' => trim($input['name']),
            'price' => (float)$input['price'],
            'stock' => (int)$stock
        ]);
        exit;
    }

    // ==========================================
    // PUT: تعديل منتج (يتطلب ID)
    // ==========================================
    if ($method === 'PUT') {
        if ($id === null) {
            http_response_code(400); // Bad Request
            echo json_encode(['error' => 'ID is required']);
            exit;
        }

        // التأكد من وجود المنتج
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        // التحقق من صحة البيانات )
        $errors = [];
        if (!isset($input['name']) || trim($input['name']) === '' || mb_strlen($input['name']) > 100) {
            $errors['name'] = 'Name is required and must be 1-100 characters.';
        }
        if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
            $errors['price'] = 'Price is required and must be a number >= 0.';
        }
        $stock = isset($input['stock']) ? $input['stock'] : 0;
        if (!is_numeric($stock) || $stock < 0 || floor($stock) != $stock) {
            $errors['stock'] = 'Stock must be an integer >= 0.';
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['error' => 'validation', 'fields' => $errors]);
            exit;
        }

        // التحديث
        $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
        $stmt->execute([trim($input['name']), $input['price'], $stock, $id]);

        http_response_code(200);
        echo json_encode([
            'id' => $id,
            'name' => trim($input['name']),
            'price' => (float)$input['price'],
            'stock' => (int)$stock
        ]);
        exit;
    }

    // ==========================================
    // DELETE: حذف منتج (يتطلب ID)
    // ==========================================
    if ($method === 'DELETE') {
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            exit;
        }

        // التأكد من وجود المنتج
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        // الحذف
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);

        http_response_code(200);
        echo json_encode(['deleted' => true]);
        exit;
    }

    // إذا كان الطلب غير مدعوم
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error', 'message' => $e->getMessage()]);
}