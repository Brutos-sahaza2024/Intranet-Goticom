<?php

namespace Drupal\webform_analysis\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\webform_analysis\WebformAnalysis;
use Drupal\webform_analysis\WebformAnalysisChart;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform Analysis settings form.
 */
class WebformAnalysisForm extends EntityForm {

  /**
   * The analysis variable.
   *
   * @var \Drupal\webform_analysis\WebformAnalysis
   */
  protected $analysis;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new WebformAnalysisForm object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * Get webform title.
   *
   * @return string
   *   Title.
   */
  public function getTitle() {
    return $this->entity->label();
  }

  /**
   * {@inheritdoc}
   */
  public function getBaseFormId() {
    // Do not use seven_form_node_form_alter.
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $field_name = $this->getRouteMatch()->getParameter('field_name');
    $this->analysis = new WebformAnalysis($this->entity, $field_name, $this->entityTypeManager);

    $form['#title'] = $this->getTitle();

    if (!$this->analysis->getWebform()) {
      return $form;
    }

    $chart = new WebformAnalysisChart(
      $this->entity,
      $field_name,
      $this->analysis->getComponents(),
      $this->analysis->getChartType()
    );

    $chart->build($form);

    $form['date_range'] = [
      '#type' => 'details',
      '#title' => $this->t('Date range'),
      '#open' => TRUE,
    ];

    $form['date_range']['start_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Start date'),
      '#date_date_element' => 'date',
      '#date_time_element' => 'none',
      '#default_value' => $this->analysis->getStartDate(),
    ];

    $form['date_range']['end_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('End date'),
      '#date_date_element' => 'date',
      '#date_time_element' => 'none',
      '#default_value' => $this->analysis->getEndDate(),
    ];

    $form['components_settings'] = [
      '#type'               => 'details',
      '#title'              => $this->t('Add analysis components'),
      '#open'               => FALSE,
      'analysis_components' => $this->getComponents(),
    ];

    $form['in_draft'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include draft submissions'),
      '#description' => $this->t('Enable to include draft submissions that occur, for example when forms that have multiple pages are not finished.'),
      '#default_value' => $this->analysis->getInDraft(),
    ];

    $form['analysis_chart_type'] = [
      '#type'          => 'select',
      '#title'         => $this->t('Charts type'),
      '#default_value' => $this->analysis->getChartType(),
      '#options'       => WebformAnalysis::getChartTypeOptions(),
    ];

    $form['actions']['#type'] = 'actions';

    $form['actions']['submit'] = [
      '#type'        => 'submit',
      '#value'       => $this->t('Update analysis display'),
      '#button_type' => 'primary',
      '#submit' => ['::submitForm', '::save'],
    ];

    $form['#attached']['library'][] = 'webform_analysis/webform_analysis';

    return $form;
  }

  /**
   * Get Components.
   *
   * @return array
   *   Components renderable.
   */
  public function getComponents() {

    $options = [];
    foreach ($this->analysis->getElements() as $element_name => $element) {
      $options[$element_name] = $element['#title'] ?? $element_name;
    }

    return [
      '#type'          => 'checkboxes',
      '#options'       => $options,
      '#default_value' => (array) $this->analysis->getComponents(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

    $this->analysis->setChartType($form_state->getValue('analysis_chart_type'));
    if (!empty($form_state->getValue('start_date'))) {
      $timestamp = strtotime($form_state->getValue('start_date'));
      $this->analysis->setStartDate($timestamp);
    }
    if (!empty($form_state->getValue('end_date'))) {
      $timestamp = strtotime($form_state->getValue('end_date'));
      $this->analysis->setEndDate($timestamp);
    }
    $in_draft = $form_state->getValue('in_draft');
    $this->analysis->setInDraft($in_draft);

    $components = [];
    foreach ($form_state->getValue('analysis_components') as $name => $value) {
      if ($value) {
        $components[] = $name;
      }
    }
    $this->analysis->setComponents($components);
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    return $this->analysis->getWebform()->save();
  }

}
