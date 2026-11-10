<?php

namespace Drupal\member_reference_editor_access\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

class RouteSubscriber extends RouteSubscriberBase {
  /**
  * {@inheritdoc}
  */
  protected function alterRoutes(RouteCollection $collection) {
    // Target a specific route by its machine name.
    if ($route = $collection->get('user.admin_permissions')) {
      // Set a new requirement, e.g., a specific permission.
      $route->setRequirement('_role', 'administrator');
    }
    if ($route = $collection->get('entity.user_role.collection')) {
      // Set a new requirement, e.g., a specific permission.
      $route->setRequirement('_role', 'administrator');
    }
    if ($route = $collection->get('entity.user_role.test_operation')) {
      // Set a new requirement, e.g., a specific permission.
      $route->setRequirement('_role', 'administrator');
    }
    if ($route = $collection->get('user.role.settings')) {
      // Set a new requirement, e.g., a specific permission.
      $route->setRequirement('_role', 'administrator');
    }
    if ($route = $collection->get('user.role_add')) {
      // Set a new requirement, e.g., a specific permission.
      $route->setRequirement('_role', 'administrator');
    }
  }

}
