<?php

namespace Drupal\wp_members_sync\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\wp_members_sync\Service\WordPressTaxonomySync;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Messenger\MessengerInterface;

/**
 * Formulaire de synchronisation des taxonomies WordPress.
 */
class TaxonomySyncForm extends FormBase {

  /**
   * Le service de synchronisation.
   *
   * @var \Drupal\custom_taxonomy_sync\Service\WordPressTaxonomySync
   */
  protected $syncService;

  /**
   * Le service messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * Constructeur.
   */
  public function __construct(WordPressTaxonomySync $sync_service, MessengerInterface $messenger) {
    $this->syncService = $sync_service;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('custom_taxonomy_sync.wordpress_sync'),
      $container->get('messenger')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'custom_taxonomy_sync_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    
    $form['description'] = [
      '#type' => 'markup',
      '#markup' => '<p>' . $this->t('Synchronisez les taxonomies depuis WordPress vers Drupal. Les termes seront créés ou mis à jour en fonction de leur ID WordPress.') . '</p>',
    ];

    // Récupérer les mappings configurés depuis le service
    $taxonomy_mapping = [
      'all' => $this->t('Toutes les taxonomies'),
      'categorie_membre' => $this->t("Catégorie membre"),
    ];

    $form['taxonomy'] = [
      '#type' => 'select',
      '#title' => $this->t('Taxonomie à synchroniser'),
      '#options' => $taxonomy_mapping,
      '#default_value' => 'all',
      '#description' => $this->t('Sélectionnez la taxonomie à synchroniser depuis WordPress.'),
      '#required' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Synchroniser'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $taxonomy = $form_state->getValue('taxonomy');

    try {
      if ($taxonomy === 'all') {
        // Synchroniser toutes les taxonomies
        $results = $this->syncService->syncAllTaxonomies();
        
        $total_created = 0;
        $total_updated = 0;
        $total_skipped = 0;
        $errors = [];

        foreach ($results as $tax_name => $result) {
          if ($result['success']) {
            $total_created += $result['stats']['created'];
            $total_updated += $result['stats']['updated'];
            $total_skipped += $result['stats']['skipped'];
          }
          else {
            $errors[] = $this->t('@taxonomy: @error', [
              '@taxonomy' => $tax_name,
              '@error' => $result['error'] ?? $result['message'],
            ]);
          }
        }

        if (empty($errors)) {
          $this->messenger->addStatus($this->t('Synchronisation réussie : @created créés, @updated mis à jour, @skipped ignorés.', [
            '@created' => $total_created,
            '@updated' => $total_updated,
            '@skipped' => $total_skipped,
          ]));
        }
        else {
          $this->messenger->addWarning($this->t('Synchronisation partielle : @created créés, @updated mis à jour, @skipped ignorés.', [
            '@created' => $total_created,
            '@updated' => $total_updated,
            '@skipped' => $total_skipped,
          ]));
          foreach ($errors as $error) {
            $this->messenger->addError($error);
          }
        }
      }
      else {
        // Synchroniser une taxonomie spécifique
        $result = $this->syncService->syncTaxonomy($taxonomy, $taxonomy);
        
        if ($result['success']) {
          $this->messenger->addStatus($this->t('Synchronisation de "@taxonomy" réussie : @created créés, @updated mis à jour, @skipped ignorés (total: @total).', [
            '@taxonomy' => $taxonomy,
            '@total' => $result['total'],
          ]));
        }
        else {
          $this->messenger->addError($this->t('Erreur lors de la synchronisation de "@taxonomy" : @message', [
            '@taxonomy' => $taxonomy,
            '@message' => $result['message'],
          ]));
        }
      }
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('Erreur lors de la synchronisation : @message', [
        '@message' => $e->getMessage(),
      ]));
    }
  }

}