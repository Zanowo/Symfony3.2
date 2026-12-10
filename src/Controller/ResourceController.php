<?php

namespace App\Controller;

use App\Entity\Resource;
use App\Repository\RegionRepository;
use App\Repository\ResourceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/')]
class ResourceController extends AbstractController
{
    // Получаем список находок и показываем главную страницу.
    //Это маршрут главной страницы. Symfony передаёт ему репозиторий, а метод загружает находки из базы:
    #[Route('', name: 'resource_index', methods: ['GET'])]
    public function index(ResourceRepository $resources): Response
    {
        //Здесь записи сортируются по имени, затем передаются в Twig-шаблон resource/index.html.twig.
        return $this->render('resource/index.html.twig', ['resources' => $resources->findBy([], ['name' => 'ASC'])]);
    }

    // Создаём пустую запись и открываем форму добавления.
    #[Route('new', name: 'resource_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, RegionRepository $regions, ResourceRepository $resources, ValidatorInterface $validator, SluggerInterface $slugger): Response
    {
        return $this->form($request, new Resource(), $em, $regions, $resources, $validator, $slugger);
    }

    // Находим существующую запись и открываем форму редактирования.
    #[Route('{id}/edit', name: 'resource_edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, ResourceRepository $resources, EntityManagerInterface $em, RegionRepository $regions, ValidatorInterface $validator, SluggerInterface $slugger): Response
    {
        $resource = $resources->find($id) ?? throw $this->createNotFoundException();
        return $this->form($request, $resource, $em, $regions, $resources, $validator, $slugger);
    }

    // Общая обработка формы добавления и редактирования.
    private function form(Request $request, Resource $resource, EntityManagerInterface $em, RegionRepository $regions, ResourceRepository $resources, ValidatorInterface $validator, SluggerInterface $slugger): Response
    {
        $isNew = $resource->getId() === null;
        $errors = [];
        // GET показывает форму, POST обрабатывает отправленные поля.
        if ($request->isMethod('POST')) {
            $resource->setName((string) $request->request->get('name')) //Значение поля name передаётся в сущность. 
                                                                        //По такому же принципу заполняются описание, тип, количество и выбранный остров.
                ->setDescription((string) $request->request->get('description'))
                ->setKind((string) $request->request->get('kind'))
                ->setQuantity((int) $request->request->get('quantity', 0))
                ->setRegion($regions->find((int) $request->request->get('region')));
            $relatedId = (int) $request->request->get('related_resource');
            $resource->setRelatedResource($relatedId ? $resources->find($relatedId) : null);

            // Проверяем картинку и сохраняем её на диск, если она выбрана.
            $upload = $request->files->get('image');
            if ($upload) {
                if (!in_array($upload->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $errors[] = 'Допустимы изображения JPG, PNG или WebP.';
                } elseif ($upload->getSize() > 3 * 1024 * 1024) {
                    $errors[] = 'Размер изображения не должен превышать 3 МБ.';
                } else {
                    $name = $slugger->slug(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME));
                    $fileName = $name.'-'.bin2hex(random_bytes(5)).'.'.$upload->guessExtension();//название для файлов чтобы не перезаписывались они
                    try { $upload->move($this->getParameter('kernel.project_dir').'/public/uploads', $fileName); $resource->setImageName($fileName); }
                    catch (FileException) { $errors[] = 'Не удалось сохранить изображение.'; }
                }
            }
            // Проверяем значения по правилам, указанным в сущности.
            foreach ($validator->validate($resource) as $error) { $errors[] = $error->getMessage(); }
            if (!$errors) {
                // Записываем изменения в базу и сообщаем об успехе.
                $em->persist($resource); $em->flush(); //persist() сообщает Doctrine, что объект нужно сохранить. 
                                                       //flush() отправляет изменения в базу MySQL.
                $this->addFlash('success', $isNew ? 'Находка добавлена в дневник.' : 'Изменения сохранены.');
                return $this->redirectToRoute('resource_index');
            }
            //При переходе на адрес вида /5/edit Symfony передаёт 5 как ID. Контроллер ищет запись с таким ID.
            // Если запись найдена, её значения показываются в форме; после отправки POST-запроса изменения сохраняются через Doctrine.
        }
        return $this->render('resource/form.html.twig', ['resource' => $resource, 'regions' => $regions->findAll(), 'allResources' => $resources->findAll(), 'errors' => $errors]);
    }

    // Удаляем запись.
    //Кнопка удаления отправляет POST-форму.
    //Затем удаляет изображение с диска, если оно есть, удаляет запись через Doctrine и перенаправляет на список.
    #[Route('{id}/delete', name: 'resource_delete', methods: ['POST'])]
    public function delete(int $id, ResourceRepository $resources, EntityManagerInterface $em): Response
    {
        $resource = $resources->find($id) ?? throw $this->createNotFoundException();
        if ($resource->getImageName()) { $path = $this->getParameter('kernel.project_dir').'/public/uploads/'.$resource->getImageName(); if (is_file($path)) { unlink($path); } }
        $em->remove($resource); $em->flush(); $this->addFlash('success', 'Запись удалена.');
        return $this->redirectToRoute('resource_index');
    }
}
