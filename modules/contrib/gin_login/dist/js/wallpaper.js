((Drupal, drupalSettings, once) => {
  Drupal.behaviors.ginLoginWallpaper = {
    attach: function(context) {
      once("ginLogin", ".user-form-page__wallpaper", context).forEach((() => {
        Drupal.ginLoginWallpaper.randomWallpaper();
      }));
    }
  }, Drupal.ginLoginWallpaper = {
    randomWallpaper: () => {
      const path = drupalSettings.gin_login.path + "/images/wallpapers/", wallpapers = ["eberhard-grossgasteiger-v5qZ8VnPamg-unsplash.jpg", "claudio-schwarz-XmXQ5Ek60pk-unsplash"], wallpaper = wallpapers[Math.floor(Math.random() * wallpapers.length)];
      let image = new Image;
      image.src = path + wallpaper, image.alt = "", document.querySelector(".gin-login .user-form-page__wallpaper").appendChild(image);
    }
  };
})(Drupal, drupalSettings, once);