<?php
require_once __DIR__ . '/../../config/app.php';
AuthMiddleware::requireAuth();

$upcoming = AssignmentModel::getUpcoming(currentUserId(), 6);
jsonResponse(['success'=>true,'upcoming'=>$upcoming]);
