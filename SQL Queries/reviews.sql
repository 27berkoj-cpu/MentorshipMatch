CREATE TABLE `mentorshipmatch`.`reviews` (
  `reviews_id` INT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `mentor_id` INT NOT NULL,
  `rating` INT NOT NULL,
  `review_msg` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reviews_id`),
  INDEX `student_id_idx` (`student_id` ASC) VISIBLE,
  INDEX `mentor_id_idx` (`mentor_id` ASC) VISIBLE,
  CONSTRAINT `reviews_student`
    FOREIGN KEY (`student_id`)
    REFERENCES `mentorshipmatch`.`studentstb` (`student_id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION,
  CONSTRAINT `reviews_mentor`
    FOREIGN KEY (`mentor_id`)
    REFERENCES `mentorshipmatch`.`mentorstb` (`mentor_id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION);


