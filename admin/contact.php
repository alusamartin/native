<?php include "header.php"; ?>
<!-- //header-ends -->
<div id="page-wrapper">
  <div class="graphs">
    <div class="xs">
      <div class="col-md-8 inbox_right">
        <div class="Compose-Message">
          <div class="panel panel-default">
            <div class="panel-heading">
              Contact Us
            </div>
            <?php if(get("success")):?>
              <div>
                <?=App::message("success", "Thank you for contacting us. We'll get back to you soon!")?>
              </div>
            <?php endif;?>
            <?php if(get("error")):?>
              <div>
                <?=App::message("error", "Please fill in all required fields correctly.")?>
              </div>
            <?php endif;?>
            <div class="panel-body panel-body-com-m">
              <form method="post" action="../handlers/contact-form-handler.php" class="contact-form">
                <?=csrf_field()?>
                <div class="row">
                  <div class="col-md-6 margin-15">
                    <div class="form-group">
                      <input type="text" id="name" name="name" class="form-control input-lg" placeholder="Name *" required>
                    </div>
                    <div class="form-group">
                      <input type="email" id="email" name="email" class="form-control input-lg" placeholder="Email *" required>
                    </div>
                    <div class="form-group">
                      <input type="text" id="phone" name="phone" class="form-control input-lg" placeholder="Phone Number">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <textarea cols="6" rows="7" name="message" class="form-control input-lg" placeholder="Your Message *" required></textarea>
                    </div>
                  </div>
                  <div class="col-md-12">
                    <input id="submit" name="submit" type="submit" class="btn btn-gold btn-lg pull-right" value="Send Message">
                  </div>
                </div>
                <div class="clearfix"></div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="clearfix"></div>
    </div>
  </div>
  <?php include "footer.php"; ?>
