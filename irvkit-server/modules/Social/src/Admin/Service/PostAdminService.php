<?php
declare(strict_types=1);

namespace Modules\Social\src\Admin\Service;

use Modules\Social\src\Domain\Repository\PostRepository;

// final class PostAdminService
// {
//     public function __construct(private PostRepository $repo) {}

//     /** 列表 */
//     public function list(array $f): array
//     {
//         return $this->repo->adminList($f);
//     }

//     /** 详情 */
//     public function get(int $id): ?array
//     {
//         return $this->repo->findById($id);
//     }

//     /** 管理操作 */
//     public function moderate(int $id, string $action, int $adminId): bool
//     {
//         $map = ['hide'=>0,'unhide'=>1,'lock'=>3,'unlock'=>1,'delete'=>2,'restore'=>1];
//         if (!isset($map[$action])) return false;
//         return $this->repo->setStatus($id, $map[$action]);
//     }

//     /** 删除（硬/软） */
//     public function delete(int $id, bool $hard): bool
//     {
//         return $hard ? $this->repo->hardDelete($id) : $this->repo->setStatus($id, 2);
//     }
// }