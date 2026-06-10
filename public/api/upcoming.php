<?php
// api/upcoming.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/models/UserModel.php';
require_once __DIR__ . '/../../src/models/AssignmentModel.php';
AuthMiddleware::requireAuth();

$upcoming = AssignmentModel::getUpcoming(currentUserId(), 6);
jsonResponse(['success'=>true,'upcoming'=>$upcoming]);
