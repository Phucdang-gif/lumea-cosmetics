<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

/**
 * Dịch vụ quản lý sản phẩm cho Web-Admin: Thêm/Sửa (EER specs + biến thể + upload ảnh), Ẩn/Xoá theo điều kiện đã bán.
 */
class ProductAdminService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getLevel3Categories(): array
    {
        $sql = 'SELECT c3.id, c3.name, c3.product_type,
                       c2.name AS parent_l2, c1.name AS parent_l1
                FROM categories c3
                INNER JOIN categories c2 ON c2.id = c3.parent_id
                INNER JOIN categories c1 ON c1.id = c2.parent_id
                WHERE c3.level = 3
                ORDER BY c1.sort_order ASC, c2.sort_order ASC, c3.sort_order ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getBrands(): array
    {
        return $this->pdo->query('SELECT id, name FROM brands ORDER BY name ASC')->fetchAll();
    }

    public function getConcernsGrouped(): array
    {
        $rows = $this->pdo->query('SELECT id, group_type, name FROM concerns ORDER BY id ASC')->fetchAll();
        $grouped = ['skin' => [], 'hair' => [], 'lip' => [], 'body' => []];
        foreach ($rows as $r) {
            $grouped[$r['group_type']][] = $r;
        }
        return $grouped;
    }

    public function listProducts(array $filters = []): array
    {
        $sql = 'SELECT p.id, p.name, p.product_type, p.is_hidden, p.sold_count, p.created_at,
                       b.name AS brand_name, c.name AS category_name,
                       (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id) AS variant_count,
                       (SELECT COALESCE(SUM(pv.stock), 0) FROM product_variants pv WHERE pv.product_id = p.id) AS total_stock,
                       (SELECT COALESCE(MIN(COALESCE(NULLIF(pv.sale_price, 0), pv.price)), p.min_price)
                        FROM product_variants pv WHERE pv.product_id = p.id) AS min_price,
                       (SELECT pi.image_path FROM product_images pi
                        WHERE pi.product_id = p.id
                        ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image,
                       (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) AS order_item_count
                FROM products p
                INNER JOIN brands b ON b.id = p.brand_id
                INNER JOIN categories c ON c.id = p.category_id
                WHERE 1=1';
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (p.name LIKE :q1 OR b.name LIKE :q2 OR c.name LIKE :q3)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $catId = (int) ($filters['category_id'] ?? 0);
        if ($catId > 0) {
            $sql .= ' AND p.category_id = :cid';
            $params[':cid'] = $catId;
        }

        $brandId = (int) ($filters['brand_id'] ?? 0);
        if ($brandId > 0) {
            $sql .= ' AND p.brand_id = :bid';
            $params[':bid'] = $brandId;
        }

        $vis = trim((string) ($filters['visibility'] ?? ''));
        if ($vis === 'visible') {
            $sql .= ' AND p.is_hidden = 0';
        } elseif ($vis === 'hidden') {
            $sql .= ' AND p.is_hidden = 1';
        }

        $sql .= ' ORDER BY p.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProductForEdit(int $productId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }

        $vStmt = $this->pdo->prepare('SELECT * FROM product_variants WHERE product_id = :pid ORDER BY id ASC');
        $vStmt->execute([':pid' => $productId]);
        $variants = $vStmt->fetchAll();

        $cStmt = $this->pdo->prepare('SELECT concern_id FROM product_concerns WHERE product_id = :pid');
        $cStmt->execute([':pid' => $productId]);
        $concernIds = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));

        $imgStmt = $this->pdo->prepare(
            'SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1'
        );
        $imgStmt->execute([':pid' => $productId]);
        $primaryImage = $imgStmt->fetch() ?: null;

        $specs = [];
        $specTableMap = [
            'skincare'  => 'product_skincare_specs',
            'makeup'    => 'product_makeup_specs',
            'fragrance' => 'product_fragrance_specs',
            'hair'      => 'product_hair_specs',
            'tools'     => 'product_tool_specs',
        ];
        $type = (string) $product['product_type'];
        if (isset($specTableMap[$type])) {
            $spStmt = $this->pdo->prepare('SELECT * FROM ' . $specTableMap[$type] . ' WHERE product_id = :pid LIMIT 1');
            $spStmt->execute([':pid' => $productId]);
            $specs = $spStmt->fetch() ?: [];
        }

        return [
            'product'       => $product,
            'variants'      => $variants,
            'concern_ids'   => $concernIds,
            'primary_image' => $primaryImage,
            'specs'         => $specs,
        ];
    }

    public static function slugify(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
            'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
            'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
            'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
            'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
            'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
        ];
        $str = strtr(trim($text), $map);
        $str = strtolower($str);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str) ?? '';
        $str = trim($str, '-');
        return $str !== '' ? $str : 'san-pham';
    }

    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = self::slugify($name);
        $slug = $base;
        $i = 1;

        while (true) {
            $sql = 'SELECT id FROM products WHERE slug = :slug' . ($excludeId ? ' AND id <> :eid' : '') . ' LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $params = [':slug' => $slug];
            if ($excludeId) {
                $params[':eid'] = $excludeId;
            }
            $stmt->execute($params);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $i++;
            $slug = $base . '-' . $i;
        }
    }

    /**
     * Xử lý upload ảnh sản phẩm (giới hạn 5MB, chỉ nhận jpg/jpeg/png/webp/svg).
     *
     * @return array{ok:bool, path?:string, message?:string}
     */
    private function handleImageUpload(?array $file): array
    {
        if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null];
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Upload ảnh thất bại (mã lỗi ' . (int) $file['error'] . ').'];
        }

        $maxSize = 5 * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxSize) {
            return ['ok' => false, 'message' => 'Ảnh vượt quá kích thước tối đa 5MB.'];
        }

        $origName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'message' => 'Chỉ chấp nhận định dạng ảnh JPG, PNG, WEBP hoặc SVG.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($ext !== 'svg') {
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo === false) {
                return ['ok' => false, 'message' => 'Tệp tải lên không phải hình ảnh hợp lệ.'];
            }
        }

        $targetDir = APP_ROOT . '/uploads/products';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $targetDir . '/' . $filename;

        $moved = is_uploaded_file($tmpPath) ? @move_uploaded_file($tmpPath, $dest) : @rename($tmpPath, $dest);
        if (!$moved) {
            return ['ok' => false, 'message' => 'Không thể lưu tệp ảnh vào thư mục uploads/products/.'];
        }

        return ['ok' => true, 'path' => 'uploads/products/' . $filename];
    }

    /**
     * Thêm mới hoặc cập nhật sản phẩm (đồng bộ product_type từ danh mục Level 3, EER specs, variants, ảnh).
     *
     * @return array{ok:bool, message:string, errors?:array<string,string>, product_id?:int}
     */
    public function saveProduct(?int $productId, array $input, ?array $imageFile = null): array
    {
        $isEdit        = ($productId !== null && $productId > 0);
        $name          = trim((string) ($input['name'] ?? ''));
        $brandId       = (int) ($input['brand_id'] ?? 0);
        $categoryId    = (int) ($input['category_id'] ?? 0);
        $originCountry = trim((string) ($input['origin_country'] ?? ''));
        $paoRaw        = trim((string) ($input['pao_months'] ?? ''));
        $paoMonths     = $paoRaw !== '' ? max(0, (int) $paoRaw) : null;
        $description   = trim((string) ($input['description'] ?? ''));
        $ingredients   = trim((string) ($input['ingredients'] ?? ''));
        $isHidden      = !empty($input['is_hidden']) ? 1 : 0;
        $concernIds    = array_values(array_unique(array_filter(array_map('intval', (array) ($input['concern_ids'] ?? [])))));

        $errors = [];
        if ($name === '' || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 200) {
            $errors['name'] = 'Tên sản phẩm phải từ 2 đến 200 ký tự.';
        }
        if ($brandId <= 0) {
            $errors['brand_id'] = 'Vui lòng chọn thương hiệu.';
        }

        // Kiểm tra danh mục Level 3 & lấy product_type đồng bộ
        $catStmt = $this->pdo->prepare('SELECT id, level, product_type FROM categories WHERE id = :id LIMIT 1');
        $catStmt->execute([':id' => $categoryId]);
        $catRow = $catStmt->fetch();
        if (!$catRow || (int) $catRow['level'] !== 3) {
            $errors['category_id'] = 'Sản phẩm phải thuộc một danh mục cấp 3 hợp lệ.';
        }
        $productType = $catRow ? (string) $catRow['product_type'] : 'skincare';

        // Parse & validate danh sách biến thể
        $rawVariants = $input['variants'] ?? [];
        $variants = [];
        if (is_array($rawVariants)) {
            foreach ($rawVariants as $v) {
                if (!is_array($v)) continue;
                $vName = trim((string) ($v['variant_name'] ?? ''));
                $sku   = strtoupper(trim((string) ($v['sku'] ?? '')));
                $price = (float) ($v['price'] ?? 0);
                if ($vName === '' && $sku === '' && $price <= 0) {
                    continue; // Bỏ qua dòng trống
                }
                if ($vName === '' || $sku === '' || $price <= 0) {
                    $errors['variants'] = 'Mỗi biến thể cần có đầy đủ Tên phiên bản, SKU và Giá bán > 0.';
                    break;
                }
                $saleRaw   = trim((string) ($v['sale_price'] ?? ''));
                $salePrice = ($saleRaw !== '' && (float) $saleRaw > 0 && (float) $saleRaw < $price) ? (float) $saleRaw : null;
                $shadeHex  = trim((string) ($v['shade_hex'] ?? ''));
                if ($shadeHex !== '' && !preg_match('/^#[0-9a-fA-F]{6}$/', $shadeHex)) {
                    $shadeHex = '';
                }
                $expiryRaw = trim((string) ($v['expiry_date'] ?? ''));

                $variants[] = [
                    'id'           => (int) ($v['id'] ?? 0),
                    'variant_name' => $vName,
                    'sku'          => $sku,
                    'shade_hex'    => $shadeHex !== '' ? $shadeHex : null,
                    'price'        => $price,
                    'sale_price'   => $salePrice,
                    'stock'        => max(0, (int) ($v['stock'] ?? 0)),
                    'batch_no'     => trim((string) ($v['batch_no'] ?? '')) ?: null,
                    'expiry_date'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryRaw) ? $expiryRaw : null,
                ];
            }
        }

        if (empty($variants)) {
            $errors['variants'] = 'Sản phẩm phải có ít nhất 1 biến thể hợp lệ (tên phiên bản, SKU, giá > 0).';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'message' => 'Vui lòng kiểm tra lại thông tin sản phẩm.', 'errors' => $errors];
        }

        $uploadRes = $this->handleImageUpload($imageFile);
        if (!$uploadRes['ok']) {
            return [
                'ok'      => false,
                'message' => (string) $uploadRes['message'],
                'errors'  => ['product_image' => (string) $uploadRes['message']],
            ];
        }
        $uploadedPath = $uploadRes['path'] ?? null;

        try {
            $this->pdo->beginTransaction();

            // Tính min_price từ danh sách biến thể để đồng bộ cột products.min_price
            $minPrice = min(array_map(static function (array $v): float {
                return (float) ($v['sale_price'] ?? $v['price']);
            }, $variants));

            $oldType = null;
            if ($isEdit) {
                $oldStmt = $this->pdo->prepare('SELECT id, product_type FROM products WHERE id = :id LIMIT 1');
                $oldStmt->execute([':id' => $productId]);
                $oldRow = $oldStmt->fetch();
                if (!$oldRow) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'message' => 'Không tìm thấy sản phẩm cần chỉnh sửa.'];
                }
                $oldType = (string) $oldRow['product_type'];

                $this->pdo->prepare(
                    'UPDATE products
                     SET brand_id = :bid, category_id = :cid, product_type = :ptype,
                         name = :name, min_price = :mprice, description = :desc,
                         ingredients = :ing, origin_country = :orig, pao_months = :pao,
                         is_hidden = :hidden
                     WHERE id = :id'
                )->execute([
                    ':bid'    => $brandId,
                    ':cid'    => $categoryId,
                    ':ptype'  => $productType,
                    ':name'   => $name,
                    ':mprice' => $minPrice,
                    ':desc'   => $description !== '' ? $description : null,
                    ':ing'    => $ingredients !== '' ? $ingredients : null,
                    ':orig'   => $originCountry !== '' ? $originCountry : null,
                    ':pao'    => $paoMonths,
                    ':hidden' => $isHidden,
                    ':id'     => $productId,
                ]);
                $savedId = (int) $productId;
            } else {
                $this->pdo->prepare(
                    'INSERT INTO products (brand_id, category_id, product_type, name, min_price, description, ingredients, origin_country, pao_months, is_hidden)
                     VALUES (:bid, :cid, :ptype, :name, :mprice, :desc, :ing, :orig, :pao, :hidden)'
                )->execute([
                    ':bid'    => $brandId,
                    ':cid'    => $categoryId,
                    ':ptype'  => $productType,
                    ':name'   => $name,
                    ':mprice' => $minPrice,
                    ':desc'   => $description !== '' ? $description : null,
                    ':ing'    => $ingredients !== '' ? $ingredients : null,
                    ':orig'   => $originCountry !== '' ? $originCountry : null,
                    ':pao'    => $paoMonths,
                    ':hidden' => $isHidden,
                ]);
                $savedId = (int) $this->pdo->lastInsertId();
            }

            // Đồng bộ product_concerns
            $this->pdo->prepare('DELETE FROM product_concerns WHERE product_id = :pid')->execute([':pid' => $savedId]);
            if (!empty($concernIds)) {
                $pcIns = $this->pdo->prepare('INSERT IGNORE INTO product_concerns (product_id, concern_id) VALUES (:pid, :cid)');
                foreach ($concernIds as $cid) {
                    $pcIns->execute([':pid' => $savedId, ':cid' => $cid]);
                }
            }

            // Đồng bộ bảng EER specs
            $this->syncSubtypeSpecs($savedId, $productType, $oldType, $input);

            // Đồng bộ product_variants
            $existingIds = [];
            if ($isEdit) {
                $evStmt = $this->pdo->prepare('SELECT id FROM product_variants WHERE product_id = :pid');
                $evStmt->execute([':pid' => $savedId]);
                $existingIds = array_map('intval', $evStmt->fetchAll(PDO::FETCH_COLUMN));
            }

            $keptIds = [];
            foreach ($variants as $v) {
                if ($v['id'] > 0 && in_array($v['id'], $existingIds, true)) {
                    $this->pdo->prepare(
                        'UPDATE product_variants
                         SET sku = :sku, variant_name = :vname, shade_hex = :hex,
                             price = :price, sale_price = :sprice, stock = :stock,
                             batch_no = :batch, expiry_date = :exp
                         WHERE id = :id AND product_id = :pid'
                    )->execute([
                        ':sku'    => $v['sku'],
                        ':vname'  => $v['variant_name'],
                        ':hex'    => $v['shade_hex'],
                        ':price'  => $v['price'],
                        ':sprice' => $v['sale_price'],
                        ':stock'  => $v['stock'],
                        ':batch'  => $v['batch_no'],
                        ':exp'    => $v['expiry_date'],
                        ':id'     => $v['id'],
                        ':pid'    => $savedId,
                    ]);
                    $keptIds[] = $v['id'];
                } else {
                    $this->pdo->prepare(
                        'INSERT INTO product_variants (product_id, sku, variant_name, shade_hex, price, sale_price, stock, batch_no, expiry_date)
                         VALUES (:pid, :sku, :vname, :hex, :price, :sprice, :stock, :batch, :exp)'
                    )->execute([
                        ':pid'    => $savedId,
                        ':sku'    => $v['sku'],
                        ':vname'  => $v['variant_name'],
                        ':hex'    => $v['shade_hex'],
                        ':price'  => $v['price'],
                        ':sprice' => $v['sale_price'],
                        ':stock'  => $v['stock'],
                        ':batch'  => $v['batch_no'],
                        ':exp'    => $v['expiry_date'],
                    ]);
                    $keptIds[] = (int) $this->pdo->lastInsertId();
                }
            }

            // Xoá các biến thể bị gỡ bỏ (nếu chưa có trong order_items)
            foreach ($existingIds as $oldVid) {
                if (!in_array($oldVid, $keptIds, true)) {
                    $usedStmt = $this->pdo->prepare('SELECT COUNT(*) FROM order_items WHERE variant_id = :vid');
                    $usedStmt->execute([':vid' => $oldVid]);
                    if ((int) $usedStmt->fetchColumn() === 0) {
                        $this->pdo->prepare('DELETE FROM product_variants WHERE id = :vid')->execute([':vid' => $oldVid]);
                    }
                }
            }

            // Cập nhật ảnh chính (nếu upload ảnh mới; nếu không upload khi sửa thì GIỮ NGUYÊN ảnh cũ)
            if ($uploadedPath !== null) {
                $this->pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :pid')
                    ->execute([':pid' => $savedId]);
                $this->pdo->prepare(
                    'INSERT INTO product_images (product_id, variant_id, image_path, is_primary, sort_order)
                     VALUES (:pid, NULL, :path, 1, 0)'
                )->execute([':pid' => $savedId, ':path' => $uploadedPath]);
            }

            $this->pdo->commit();

            return [
                'ok'         => true,
                'message'    => $isEdit ? 'Đã cập nhật sản phẩm thành công.' : 'Đã thêm sản phẩm mới thành công.',
                'product_id' => $savedId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $msg = $e->getMessage();
            if (stripos($msg, 'Duplicate entry') !== false && stripos($msg, 'sku') !== false) {
                return ['ok' => false, 'message' => 'Mã SKU bị trùng với sản phẩm khác. Vui lòng dùng mã SKU duy nhất.'];
            }
            return [
                'ok'      => false,
                'message' => APP_DEBUG ? $msg : 'Không thể lưu sản phẩm lúc này.',
            ];
        }
    }

    private function syncSubtypeSpecs(int $productId, string $newType, ?string $oldType, array $input): void
    {
        $tables = [
            'skincare'  => 'product_skincare_specs',
            'makeup'    => 'product_makeup_specs',
            'fragrance' => 'product_fragrance_specs',
            'hair'      => 'product_hair_specs',
            'tools'     => 'product_tool_specs',
        ];

        if ($oldType !== null && $oldType !== $newType && isset($tables[$oldType])) {
            $this->pdo->prepare('DELETE FROM ' . $tables[$oldType] . ' WHERE product_id = :pid')
                ->execute([':pid' => $productId]);
        }

        if ($newType === 'skincare') {
            $this->pdo->prepare(
                'INSERT INTO product_skincare_specs (product_id, key_ingredients, spf_rating, usage_time)
                 VALUES (:pid, :ki, :spf, :ut)
                 ON DUPLICATE KEY UPDATE key_ingredients = VALUES(key_ingredients), spf_rating = VALUES(spf_rating), usage_time = VALUES(usage_time)'
            )->execute([
                ':pid' => $productId,
                ':ki'  => trim((string) ($input['spec_key_ingredients'] ?? '')) ?: null,
                ':spf' => trim((string) ($input['spec_spf_rating'] ?? '')) ?: null,
                ':ut'  => trim((string) ($input['spec_usage_time'] ?? '')) ?: null,
            ]);
        } elseif ($newType === 'makeup') {
            $this->pdo->prepare(
                'INSERT INTO product_makeup_specs (product_id, finish_type, is_waterproof)
                 VALUES (:pid, :ft, :wp)
                 ON DUPLICATE KEY UPDATE finish_type = VALUES(finish_type), is_waterproof = VALUES(is_waterproof)'
            )->execute([
                ':pid' => $productId,
                ':ft'  => trim((string) ($input['spec_finish_type'] ?? '')) ?: null,
                ':wp'  => !empty($input['spec_is_waterproof']) ? 1 : 0,
            ]);
        } elseif ($newType === 'fragrance') {
            $conc = in_array((string) ($input['spec_concentration'] ?? 'EDP'), ['EDT', 'EDP', 'Parfum', 'Cologne'], true)
                ? (string) $input['spec_concentration']
                : 'EDP';
            $gender = in_array((string) ($input['spec_gender_target'] ?? 'unisex'), ['female', 'male', 'unisex'], true)
                ? (string) $input['spec_gender_target']
                : 'unisex';
            $this->pdo->prepare(
                'INSERT INTO product_fragrance_specs (product_id, concentration, top_notes, heart_notes, base_notes, gender_target)
                 VALUES (:pid, :conc, :top, :heart, :base, :gen)
                 ON DUPLICATE KEY UPDATE concentration = VALUES(concentration), top_notes = VALUES(top_notes),
                     heart_notes = VALUES(heart_notes), base_notes = VALUES(base_notes), gender_target = VALUES(gender_target)'
            )->execute([
                ':pid'   => $productId,
                ':conc'  => $conc,
                ':top'   => trim((string) ($input['spec_top_notes'] ?? '')) ?: null,
                ':heart' => trim((string) ($input['spec_heart_notes'] ?? '')) ?: null,
                ':base'  => trim((string) ($input['spec_base_notes'] ?? '')) ?: null,
                ':gen'   => $gender,
            ]);
        } elseif ($newType === 'hair') {
            $this->pdo->prepare(
                'INSERT INTO product_hair_specs (product_id, hair_type, is_sulfate_free)
                 VALUES (:pid, :ht, :sf)
                 ON DUPLICATE KEY UPDATE hair_type = VALUES(hair_type), is_sulfate_free = VALUES(is_sulfate_free)'
            )->execute([
                ':pid' => $productId,
                ':ht'  => trim((string) ($input['spec_hair_type'] ?? '')) ?: null,
                ':sf'  => !empty($input['spec_is_sulfate_free']) ? 1 : 0,
            ]);
        } elseif ($newType === 'tools') {
            $wmRaw = trim((string) ($input['spec_warranty_months'] ?? ''));
            $this->pdo->prepare(
                'INSERT INTO product_tool_specs (product_id, material, power_source, warranty_months)
                 VALUES (:pid, :mat, :ps, :wm)
                 ON DUPLICATE KEY UPDATE material = VALUES(material), power_source = VALUES(power_source), warranty_months = VALUES(warranty_months)'
            )->execute([
                ':pid' => $productId,
                ':mat' => trim((string) ($input['spec_material'] ?? '')) ?: null,
                ':ps'  => trim((string) ($input['spec_power_source'] ?? '')) ?: null,
                ':wm'  => $wmRaw !== '' ? max(0, (int) $wmRaw) : null,
            ]);
        }
    }

    /**
     * T5.5 — Xoá hoặc Ẩn sản phẩm theo điều kiện đã phát sinh đơn hàng hay chưa.
     *
     * @return array{ok:bool, action?:string, needs_confirm?:bool, message:string}
     */
    public function deleteOrHideProduct(int $productId, bool $confirmed = false): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, is_hidden FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $prod = $stmt->fetch();

        if (!$prod) {
            return ['ok' => false, 'message' => 'Không tìm thấy sản phẩm.'];
        }

        $soldStmt = $this->pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :pid');
        $soldStmt->execute([':pid' => $productId]);
        $soldCount = (int) $soldStmt->fetchColumn();

        // Đã từng bán -> CHỈ ẨN, không xoá cứng để giữ nguyên lịch sử đơn hàng
        if ($soldCount > 0) {
            $this->pdo->prepare('UPDATE products SET is_hidden = 1 WHERE id = :id')->execute([':id' => $productId]);
            return [
                'ok'      => true,
                'action'  => 'hidden',
                'message' => 'Sản phẩm "' . $prod['name'] . '" đã phát sinh đơn hàng nên đã chuyển sang trạng thái ẨN (không xoá khỏi CSDL).',
            ];
        }

        // Chưa từng bán -> yêu cầu xác nhận lại trước khi xoá cứng
        if (!$confirmed) {
            return [
                'ok'            => true,
                'action'        => 'confirm_delete',
                'needs_confirm' => true,
                'message'       => 'Sản phẩm "' . $prod['name'] . '" chưa có lượt bán nào. Xác nhận lần cuối: bạn có chắc chắn muốn XOÁ VĨNH VIỄN không?',
            ];
        }

        $this->pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $productId]);
        return [
            'ok'      => true,
            'action'  => 'deleted',
            'message' => 'Đã xoá vĩnh viễn sản phẩm "' . $prod['name'] . '" khỏi hệ thống.',
        ];
    }

    public function toggleVisibility(int $productId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, is_hidden FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $prod = $stmt->fetch();
        if (!$prod) {
            return ['ok' => false, 'message' => 'Không tìm thấy sản phẩm.'];
        }

        $next = empty($prod['is_hidden']) ? 1 : 0;
        $this->pdo->prepare('UPDATE products SET is_hidden = :h WHERE id = :id')
            ->execute([':h' => $next, ':id' => $productId]);

        return [
            'ok'        => true,
            'is_hidden' => $next,
            'message'   => ($next === 1 ? 'Đã ẩn' : 'Đã hiện lại') . ' sản phẩm "' . $prod['name'] . '".',
        ];
    }
}
