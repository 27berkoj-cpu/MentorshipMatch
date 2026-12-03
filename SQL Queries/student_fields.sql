CREATE TABLE `mentorshipmatch`.`student_fields` (
  `studentfields_id` INT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `field_id` INT NOT NULL,
  PRIMARY KEY (`studentfields_id`),
  INDEX `student_id_idx` (`student_id` ASC) VISIBLE,
  INDEX `field_id_idx` (`field_id` ASC) VISIBLE,
  CONSTRAINT `student_id`
    FOREIGN KEY (`student_id`)
    REFERENCES `mentorshipmatch`.`studentstb` (`student_id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION,
  CONSTRAINT `field_id`
    FOREIGN KEY (`field_id`)
    REFERENCES `mentorshipmatch`.`fields` (`idfields`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION);

ALTER TABLE `mentorshipmatch`.`student_fields` 
ADD UNIQUE INDEX `studentfields_id_UNIQUE` (`studentfields_id` ASC) VISIBLE;
;


