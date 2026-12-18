
import os
import sys
from pathlib import Path

# Prevent python files from shadowing Python's email package.
script_directory = str(Path(__file__).resolve().parent)
sys.path = [
    entry for entry in sys.path
    if str(Path(entry or os.getcwd()).resolve()) != script_directory
]
#Import the email package after removing the script directory from sys.path.
import smtplib
import ssl
from datetime import datetime
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText



        
subject = "MentorshipMatch: Session Booking Confirmation" #set the subject line for the email


def send_email(msg):
    # Read SMTP credentials at send time so secrets stay in the server environment.
    sender_email = os.getenv("MENTORSHIPMATCH_SMTP_USERNAME")
    sender_password = os.getenv("MENTORSHIPMATCH_SMTP_PASSWORD")
    smtp_host = os.getenv("MENTORSHIPMATCH_SMTP_HOST", "smtp.gmail.com")
    smtp_security = os.getenv("MENTORSHIPMATCH_SMTP_SECURITY", "ssl").lower()

    if not sender_email or not sender_password: # Check if required email credentials are set
        raise ValueError(
            "Set MENTORSHIPMATCH_SMTP_USERNAME and "
            "MENTORSHIPMATCH_SMTP_PASSWORD in the server environment."
        )
    msg['From'] = sender_email # Set the sender's email address to the mentorshipmatch SMTP username which is the email address for the webapp.
    if smtp_security not in ("ssl", "starttls"):
        raise ValueError("MENTORSHIPMATCH_SMTP_SECURITY must be ssl or starttls.")

    default_port = "465" if smtp_security == "ssl" else "587" # Set the default SMTP port based on the security setting.
    smtp_port = int(os.getenv("MENTORSHIPMATCH_SMTP_PORT", default_port))
    ssl_context = ssl.create_default_context()

    # Establishes an SMTP connection using the configured security protocol which adds security to the connection.
    if smtp_security == "ssl":
        connection = smtplib.SMTP_SSL(
            smtp_host,
            smtp_port,
            context=ssl_context,
            timeout=20
        )
    else:
        connection = smtplib.SMTP(smtp_host, smtp_port, timeout=20)
    # Use a context manager to ensure the connection is properly closed after sending the email.
    with connection as server:
        if smtp_security == "starttls":
            server.starttls(context=ssl_context)

        server.login(sender_email, sender_password)
        server.send_message(msg)


def automated_email( #All the parameters from the php file that is needed to send the email are passed to this function.
    recipientEmail,
    studentName,
    mentorName,
    sessionDateTime,
    duration,
    sessionType,
    mentorCurrentCareer="Not specified",
    mentorField="Not specified",
):
    # datetime-local submits a local time without a timezone; format it without conversion.
    formatted_session_datetime = datetime.fromisoformat(sessionDateTime).strftime(
        "%B %d, %Y at %I:%M %p"
    )
    # Strip whitespace and provide default values for mentor career and field if they are empty.
    mentorCurrentCareer = mentorCurrentCareer.strip() or "Not specified"
    mentorField = mentorField.strip() or "Not specified"

    # Create email
    msg = MIMEMultipart()
    msg['To'] = recipientEmail
    msg['Subject'] = subject
    # Create the email body with the provided details.
    body = """Hello {}, 

Your mentoring session has been successfully booked with the following details:

Mentor: {}
Current Career: {}
Field: {}
Date and Time: {}
Duration: {} minutes
Session Type: {}

Check your sessions page to see if your mentor has accepted the request.

Thank you for using MentorshipMatch! We hope you have an awesome and educational session with your mentor.

Best regards,
The MentorshipMatch Team""".format( #Order of the variables in the format string matches the order of the parameters passed to the function.
        studentName,
        mentorName,
        mentorCurrentCareer,
        mentorField,
        formatted_session_datetime,
        duration,
        sessionType
    )

    msg.attach(MIMEText(body, 'plain'))
    send_email(msg)

#This email is for the mentor to notify them that a student has requested a session with them. It includes the student's name, email, session details, and a link to respond to the request.
def mentor_booking_notification( 
    recipientEmail,
    mentorName,
    studentName,
    studentEmail,
    sessionDateTime,
    duration,
    sessionType,
    fieldOfFocus,
    requestsUrl,
):
    # The mentor should know the request is pending and have a direct way to respond.
    formatted_session_datetime = datetime.fromisoformat(sessionDateTime).strftime(
        "%B %d, %Y at %I:%M %p"
    )
    # Create email
    msg = MIMEMultipart()
    msg['To'] = recipientEmail
    msg['Subject'] = "MentorshipMatch: A Student Has Requested a Session"

    body = """Hello, {},

A student has requested a mentoring session with you. Go to your requests page to review and respond to the request.

Student: {}
Student Email: {}
Date and Time: {}
Duration: {} minutes
Session Type: {}
Field of Focus: {}

Review and respond to the request: {}

Best regards,
The MentorshipMatch Team""".format(
        mentorName,
        studentName,
        studentEmail,
        formatted_session_datetime,
        duration,
        sessionType,
        fieldOfFocus,
        requestsUrl
    )

    msg.attach(MIMEText(body, 'plain'))
    send_email(msg)

#This email is for the student to notify them that their session request has been accepted by the mentor. It includes the mentor's name, session details, and a confirmation message.
def session_accepted_notification(
    recipientEmail,
    studentName,
    mentorName,
    sessionDateTime,
    duration,
    sessionType,
    fieldOfFocus,
):
    formatted_session_datetime = datetime.fromisoformat(sessionDateTime).strftime(
        "%B %d, %Y at %I:%M %p"
    )

    msg = MIMEMultipart()
    msg['To'] = recipientEmail
    msg['Subject'] = "MentorshipMatch: Your Session Request Was Accepted"

    body = """Hello {},

Your mentoring session request has been accepted.

Mentor: {}
Date and Time: {}
Duration: {} minutes
Session Type: {}
Field of Focus: {}

Best regards,
The MentorshipMatch Team""".format(
        studentName,
        mentorName,
        formatted_session_datetime,
        duration,
        sessionType,
        fieldOfFocus
    )

    msg.attach(MIMEText(body, 'plain'))
    send_email(msg)

# This code allows the script to be run from the command line with different arguments to send different types of emails. 
#It checks the number of arguments and calls the appropriate function based on the provided flags.
#This way this single file can handle sending different types of email notifications based on the context in which it is called.
if __name__ == '__main__':

    if len(sys.argv) == 9 and sys.argv[1] == '--session-accepted':
        try:
            session_accepted_notification(
                sys.argv[2],
                sys.argv[3],
                sys.argv[4],
                sys.argv[5],
                sys.argv[6],
                sys.argv[7],
                sys.argv[8],
            )
        except (OSError, smtplib.SMTPException, ValueError) as error:
            print(f'Unable to send session acceptance email: {error}', file=sys.stderr)
            sys.exit(1)
    elif len(sys.argv) == 11 and sys.argv[1] == '--mentor-notification':
        try:
            mentor_booking_notification(
                sys.argv[2],
                sys.argv[3],
                sys.argv[4],
                sys.argv[5],
                sys.argv[6],
                sys.argv[7],
                sys.argv[8],
                sys.argv[9],
                sys.argv[10],
            )
        except (OSError, smtplib.SMTPException, ValueError) as error:
            print(f'Unable to send mentor booking notification: {error}', file=sys.stderr)
            sys.exit(1)
    elif len(sys.argv) == 9:
        # PHP supplies the student recipient and name, mentor, booking details, career, and field.
        try:
            automated_email(
                sys.argv[1],
                sys.argv[2],
                sys.argv[3],
                sys.argv[4],
                sys.argv[5],
                sys.argv[6],
                sys.argv[7],
                sys.argv[8],
            )
        except (OSError, smtplib.SMTPException, ValueError) as error:
            print(f'Unable to send booking email: {error}', file=sys.stderr)
            sys.exit(1)
    else:
        print(
            'Expected student booking, mentor notification, or session acceptance details.',
            file=sys.stderr
        )
        sys.exit(2)
