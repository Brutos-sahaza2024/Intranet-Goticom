<?php

namespace Drupal\normalize_field\Normalizer;

use Drupal\serialization\Normalizer\ContentEntityNormalizer;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\EntityTypeRepositoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;

/**
 * Normalizer pour inclure les valeurs des entités référencées.
 */
class CustomEntityReferenceNormalizer extends ContentEntityNormalizer {

  /**
   * Constructs a CustomEntityReferenceNormalizer object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityTypeRepositoryInterface $entity_type_repository
   *   The entity type repository.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    EntityTypeRepositoryInterface $entity_type_repository,
    EntityFieldManagerInterface $entity_field_manager
  ) {
    parent::__construct($entity_type_manager, $entity_type_repository, $entity_field_manager);
  }

  /**
   * {@inheritdoc}
   */
  public function normalize($object, $format = NULL, array $context = []): array|string|int|float|bool|\ArrayObject|NULL {
    $data = parent::normalize($object, $format, $context);
    
    // Ne traiter que si c'est un tableau
    if (!is_array($data)) {
      return $data;
    }
    
    // Parcourir tous les champs de l'entité
    foreach ($object->getFields() as $field_name => $field) {
      // Vérifier si le champ existe dans les données normalisées
      if (!isset($data[$field_name]) || !is_array($data[$field_name])) {
        continue;
      }
      
      $field_definition = $field->getFieldDefinition();
      $field_type = $field_definition->getType();
      
      // Traiter uniquement les champs entity_reference
      if ($field_type !== 'entity_reference' && $field_type !== 'entity_reference_revisions') {
        continue;
      }
      
      $target_type = $field_definition->getSetting('target_type');
      
      foreach ($data[$field_name] as $delta => &$item) {
        if (!isset($item['target_id'])) {
          continue;
        }
        
        try {
          $storage = $this->entityTypeManager->getStorage($target_type);
          $entity = $storage->load($item['target_id']);
          
          if (!$entity) {
            continue;
          }
          
          $item['label'] = $entity->label();
          
          switch ($target_type) {
            case 'taxonomy_term':
              if (method_exists($entity, 'getName')) {
                $item['term'] = $entity->toArray();
              }
              break;
              
            case 'node':
              if (method_exists($entity, 'getTitle')) {
                $item['node'] = $entity->toArray();
              }
              break;
            
            case 'paragraph':
              $item['paragraph'] = $entity->toArray();
              break;
            
          }
        } 
        catch (\Exception $e) {
          \Drupal::logger('normalize_field')->error(
            'Error loading @type entity @id: @message',
            [
              '@type' => $target_type,
              '@id' => $item['target_id'],
              '@message' => $e->getMessage(),
            ]
          );
        }
      }
    }
    
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function getSupportedTypes(?string $format): array {
    return [
      'Drupal\Core\Entity\ContentEntityInterface' => TRUE,
    ];
  }

}