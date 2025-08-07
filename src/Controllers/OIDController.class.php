<?php

namespace Controllers;

use Models\OID;
use Models\OIDTemplate;

/**
 * OID controller
 */
class OIDController extends Controller
{
    /**
     * Handle OID request
     *
     * @return void
     */
    public function handle(): void
    {
        // Require authentication and admin privileges
        $this->requireAuthentication();
        $this->requireAdmin();
        
        // Get action
        $action = $this->get('action', 'list');
        
        // Handle action
        switch ($action) {
            case 'list':
                $this->listOIDs();
                break;
            case 'add':
                $this->addOID();
                break;
            case 'edit':
                $this->editOID();
                break;
            case 'delete':
                $this->deleteOID();
                break;
            case 'templates':
                $this->listTemplates();
                break;
            case 'template_add':
                $this->addTemplate();
                break;
            case 'template_edit':
                $this->editTemplate();
                break;
            case 'template_delete':
                $this->deleteTemplate();
                break;
            default:
                $this->redirect('index.php?page=oids');
                break;
        }
    }
    
    /**
     * List OIDs
     *
     * @return void
     */
    private function listOIDs(): void
    {
        // Get all OIDs
        $oids = OID::getAll(false);
        // Get all OID templates (include inactive)
        $templates = OIDTemplate::getAll(false);
        
        // Render OIDs template
        $this->render('oids', [
            'pageTitle' => 'OID Management',
            'oids' => $oids,
            'templates' => $templates
        ]);
    }
    
    /**
     * Add OID
     *
     * @return void
     */
    private function addOID(): void
    {
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $oidString = $this->post('oid_string');
            $type = $this->post('type');
            $description = $this->post('description');
            
            // Validate form data
            if (empty($name) || empty($oidString) || empty($type)) {
                $this->redirect('index.php?page=oids&error=Name, OID string, and type are required');
                return;
            }
            
            // Create OID
            $oid = new OID($name, $oidString, $type, $description);
            if ($oid->save()) {
                $this->redirect('index.php?page=oids&success=OID added successfully');
            } else {
                $this->redirect('index.php?page=oids&error=Failed to add OID');
            }
        } else {
            // Render add OID template
            $this->render('oid_add', [
                'pageTitle' => 'Add OID',
                'types' => [
                    OID::TYPE_PAGE_COUNT => 'Page Count',
                    OID::TYPE_TONER_MAX => 'Toner Maximum Level',
                    OID::TYPE_TONER_CURRENT => 'Toner Current Level'
                ]
            ]);
        }
    }
    
    /**
     * Edit OID
     *
     * @return void
     */
    private function editOID(): void
    {
        // Get OID ID
        $oidId = (int)$this->get('id');
        
        // Check if OID exists
        $oid = OID::getById($oidId);
        if (!$oid) {
            $this->redirect('index.php?page=oids&error=OID not found');
            return;
        }
        
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $oidString = $this->post('oid_string');
            $type = $this->post('type');
            $description = $this->post('description');
            $active = (bool)$this->post('active', true);
            
            // Validate form data
            if (empty($name) || empty($oidString) || empty($type)) {
                $this->redirect("index.php?page=oids&action=edit&id={$oidId}&error=Name, OID string, and type are required");
                return;
            }
            
            // Update OID
            $oid->setName($name)
                ->setOidString($oidString)
                ->setType($type)
                ->setDescription($description)
                ->setActive($active);
            
            if ($oid->save()) {
                $this->redirect('index.php?page=oids&success=OID updated successfully');
            } else {
                $this->redirect("index.php?page=oids&action=edit&id={$oidId}&error=Failed to update OID");
            }
        } else {
            // Render edit OID template
            $this->render('oid_edit', [
                'pageTitle' => 'Edit OID',
                'oid' => $oid,
                'types' => [
                    OID::TYPE_PAGE_COUNT => 'Page Count',
                    OID::TYPE_TONER_MAX => 'Toner Maximum Level',
                    OID::TYPE_TONER_CURRENT => 'Toner Current Level'
                ]
            ]);
        }
    }
    
    /**
     * Delete OID
     *
     * @return void
     */
    private function deleteOID(): void
    {
        // Get OID ID
        $oidId = (int)$this->get('id');
        
        // Check if OID exists
        $oid = OID::getById($oidId);
        if (!$oid) {
            $this->redirect('index.php?page=oids&error=OID not found');
            return;
        }
        
        // Delete OID
        if ($oid->delete()) {
            $this->redirect('index.php?page=oids&success=OID deleted successfully');
        } else {
            $this->redirect('index.php?page=oids&error=Failed to delete OID');
        }
    }
    
    /**
     * List OID templates
     *
     * @return void
     */
    private function listTemplates(): void
    {
        // Get all templates
        $templates = OIDTemplate::getAll(false);
        
        // Render templates template
        $this->render('templates', [
            'pageTitle' => 'OID Templates',
            'templates' => $templates
        ]);
    }
    
    /**
     * Add OID template
     *
     * @return void
     */
    private function addTemplate(): void
    {
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $description = $this->post('description');
            $oidIds = $this->post('oid_ids', []);
            
            // Validate form data
            if (empty($name)) {
                $this->redirect('index.php?page=oids&action=templates&error=Name is required');
                return;
            }
            
            // Create template
            $template = new OIDTemplate($name, $description);
            
            // Add OIDs to template
            foreach ($oidIds as $oidId) {
                $oid = OID::getById((int)$oidId);
                if ($oid) {
                    $template->addOID($oid);
                }
            }
            
            if ($template->save()) {
                $this->redirect('index.php?page=oids&action=templates&success=Template added successfully');
            } else {
                $this->redirect('index.php?page=oids&action=templates&error=Failed to add template');
            }
        } else {
            // Get all OIDs
            $oids = OID::getAll();
            
            // Render add template template
            $this->render('template_add', [
                'pageTitle' => 'Add OID Template',
                'oids' => $oids
            ]);
        }
    }
    
    /**
     * Edit OID template
     *
     * @return void
     */
    private function editTemplate(): void
    {
        // Get template ID
        $templateId = (int)$this->get('id');
        
        // Check if template exists
        $template = OIDTemplate::getById($templateId);
        if (!$template) {
            $this->redirect('index.php?page=oids&action=templates&error=Template not found');
            return;
        }
        
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $description = $this->post('description');
            $active = (bool)$this->post('active', true);
            $oidIds = $this->post('oid_ids', []);
            
            // Validate form data
            if (empty($name)) {
                $this->redirect("index.php?page=oids&action=template_edit&id={$templateId}&error=Name is required");
                return;
            }
            
            // Update template
            $template->setName($name)
                ->setDescription($description)
                ->setActive($active);
            
            // Clear existing OIDs
            $templateOids = $template->getOIDs();
            foreach ($templateOids as $oid) {
                $template->removeOID($oid->getOidId());
            }
            
            // Add selected OIDs
            foreach ($oidIds as $oidId) {
                $oid = OID::getById((int)$oidId);
                if ($oid) {
                    $template->addOID($oid);
                }
            }
            
            if ($template->save()) {
                $this->redirect('index.php?page=oids&action=templates&success=Template updated successfully');
            } else {
                $this->redirect("index.php?page=oids&action=template_edit&id={$templateId}&error=Failed to update template");
            }
        } else {
            // Get all OIDs
            $oids = OID::getAll();
            
            // Get template OIDs
            $templateOids = $template->getOIDs();
            $selectedOidIds = [];
            foreach ($templateOids as $oid) {
                $selectedOidIds[] = $oid->getOidId();
            }
            
            // Render edit template template
            $this->render('template_edit', [
                'pageTitle' => 'Edit OID Template',
                'template' => $template,
                'oids' => $oids,
                'selectedOidIds' => $selectedOidIds
            ]);
        }
    }
    
    /**
     * Delete OID template
     *
     * @return void
     */
    private function deleteTemplate(): void
    {
        // Get template ID
        $templateId = (int)$this->get('id');
        
        // Check if template exists
        $template = OIDTemplate::getById($templateId);
        if (!$template) {
            $this->redirect('index.php?page=oids&action=templates&error=Template not found');
            return;
        }
        
        // Delete template
        if ($template->delete()) {
            $this->redirect('index.php?page=oids&action=templates&success=Template deleted successfully');
        } else {
            $this->redirect('index.php?page=oids&action=templates&error=Failed to delete template');
        }
    }
}