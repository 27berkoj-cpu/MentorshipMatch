CREATE TABLE `mentorshipmatch`.`mentor_field` (
  `mentorfield_id` INT NOT NULL AUTO_INCREMENT,
  `mf_mentor` INT NOT NULL,
  `mf_field` INT NOT NULL,

  PRIMARY KEY (`mentorfield_id`),

  INDEX `fk_mf_mentor_idx` (`mf_mentor` ASC) VISIBLE,
  INDEX `fk_mf_field_idx` (`mf_field` ASC) VISIBLE,

  UNIQUE INDEX `mf_mentor_field_UNIQUE`
    (`mf_mentor` ASC, `mf_field` ASC) VISIBLE,

  CONSTRAINT `fk_mf_mentor`
    FOREIGN KEY (`mf_mentor`)
    REFERENCES `mentorshipmatch`.`mentorstb` (`mentor_id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION,

  CONSTRAINT `fk_mf_field`
    FOREIGN KEY (`mf_field`)
    REFERENCES `mentorshipmatch`.`fields` (`idfields`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION
);

