from flask import Flask, request, jsonify
from flask_cors import CORS
import random
import re
import time
import logging
from transformers import pipeline, set_seed

logging.basicConfig(level=logging.INFO, 
                   format='%(asctime)s - %(name)s - %(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

app = Flask(__name__)
CORS(app)

question_generator = None

def load_model():
    global question_generator
    if question_generator is None:
        logger.info("Loading question generation model...")
        try:
            question_generator = pipeline("text2text-generation", model="valhalla/t5-small-qg-hl")
            logger.info("Question generation model loaded successfully")
        except Exception as e:
            logger.error(f"Error loading question generation model: {e}")
            question_generator = None

import threading
threading.Thread(target=load_model).start()

def generate_questions_with_t5(topic, num_questions=5):
    try:
        if question_generator is None:
            logger.warning("Question generator not loaded, using fallback questions")
            return generate_basic_questions(topic, num_questions)
        
        logger.info(f"Generating questions about {topic}")
        context_prompts = [
            f"The most important concepts of {topic} are",
            f"When studying {topic}, we learn that",
            f"Key facts about {topic} include",
            f"{topic} is characterized by",
            f"The field of {topic} involves"
        ]
        
        questions = []
        used_contexts = []
        
        for i in range(min(num_questions * 2, 10)):
            context_idx = i % len(context_prompts)
            prompt = context_prompts[context_idx]
            
            context_result = question_generator(prompt, max_length=50, num_return_sequences=1)
            context = context_result[0]['generated_text'].strip()
            
            if len(context) < 20 or context in used_contexts:
                continue
                
            used_contexts.append(context)
            
            highlight = context.split(".")[0].strip()
            qg_prompt = f"generate question: {highlight}"
            
            result = question_generator(qg_prompt, max_length=50, num_return_sequences=1)
            question_text = result[0]['generated_text'].strip()
            
            if len(question_text) < 10 or question_text.lower() == topic.lower():
                continue
                
            correct_answer = highlight
            wrong_answers = []
            
            wrong_1 = re.sub(r'\b\w+\b', lambda m: random.choice(['not', 'rarely', 'never']), correct_answer, count=1)
            wrong_2 = re.sub(r'\b\w+\b', lambda m: m.group(0) + 's' if not m.group(0).endswith('s') else m.group(0)[:-1], correct_answer, count=1)
            wrong_3 = "None of the above"
            
            wrong_answers = [wrong_1, wrong_2, wrong_3]
            
            options = [correct_answer] + wrong_answers
            random.shuffle(options)
            
            questions.append({
                "question": question_text,
                "options": options,
                "correct_answer": correct_answer
            })
            
            if len(questions) >= num_questions:
                break
        
        if len(questions) < num_questions:
            logger.info(f"Generated only {len(questions)} questions with T5, adding basic questions")
            basic_questions = generate_basic_questions(topic, num_questions - len(questions))
            questions.extend(basic_questions)
        
        return questions[:num_questions]
        
    except Exception as e:
        logger.error(f"Error generating questions with T5: {e}")
        return generate_basic_questions(topic, num_questions)

def generate_basic_questions(topic, num_questions=5):
    logger.info(f"Generating basic questions about {topic}")
    templates = [
        {
            "question_template": "What is {topic}?",
            "options_templates": [
                "A systematic process for understanding {topic}", 
                "A theoretical concept related to {subtopic}", 
                "A historical development in the field of {field}", 
                "None of the above"
            ],
            "correct_index": 0
        },
        {
            "question_template": "Which of the following is a key principle of {topic}?",
            "options_templates": [
                "{principle_1}", 
                "{principle_2}", 
                "{principle_3}", 
                "All of the above"
            ],
            "correct_index": 3
        },
        {
            "question_template": "Who is considered the founder of {topic}?",
            "options_templates": [
                "{person_1}", 
                "{person_2}", 
                "{person_3}", 
                "The founder is unknown"
            ],
            "correct_index": 0
        },
        {
            "question_template": "When did {topic} become widely recognized?",
            "options_templates": [
                "In ancient times", 
                "During the Middle Ages", 
                "In the 20th century", 
                "It's still not widely recognized"
            ],
            "correct_index": 2
        },
        {
            "question_template": "Which field is most closely related to {topic}?",
            "options_templates": [
                "{field_1}", 
                "{field_2}", 
                "{field_3}", 
                "{field_4}"
            ],
            "correct_index": 0
        }
    ]
    
    knowledge_bases = {
        "photosynthesis": {
            "subtopic": "biology",
            "field": "botany",
            "principle_1": "Light absorption by chlorophyll",
            "principle_2": "Carbon dioxide utilization",
            "principle_3": "Water as an electron donor",
            "person_1": "Jan Ingenhousz",
            "person_2": "Joseph Priestley",
            "person_3": "Melvin Calvin",
            "field_1": "Plant biology",
            "field_2": "Biochemistry",
            "field_3": "Cellular respiration",
            "field_4": "Ecology"
        },
        "machine learning": {
            "subtopic": "artificial intelligence",
            "field": "computer science",
            "principle_1": "Statistical pattern recognition",
            "principle_2": "Gradient descent optimization",
            "principle_3": "Feature extraction",
            "person_1": "Arthur Samuel",
            "person_2": "Geoffrey Hinton",
            "person_3": "Andrew Ng",
            "field_1": "Data science",
            "field_2": "Statistics",
            "field_3": "Mathematics",
            "field_4": "Computer programming"
        },
        "python programming": {
            "subtopic": "software development",
            "field": "computer science",
            "principle_1": "Object-oriented programming",
            "principle_2": "Dynamic typing",
            "principle_3": "Interpreted execution",
            "person_1": "Guido van Rossum",
            "person_2": "Tim Peters",
            "person_3": "Raymond Hettinger",
            "field_1": "Web development",
            "field_2": "Data science",
            "field_3": "Automation",
            "field_4": "Artificial intelligence"
        },
        "world war ii": {
            "subtopic": "20th century history",
            "field": "military history",
            "principle_1": "Allied cooperation",
            "principle_2": "Total war mobilization",
            "principle_3": "Technological innovation",
            "person_1": "Winston Churchill",
            "person_2": "Franklin D. Roosevelt",
            "person_3": "Adolf Hitler",
            "field_1": "Political science",
            "field_2": "International relations",
            "field_3": "Military strategy",
            "field_4": "European history"
        },
        "solar system": {
            "subtopic": "astronomy",
            "field": "planetary science",
            "principle_1": "Gravitational interaction",
            "principle_2": "Orbital mechanics",
            "principle_3": "Planetary formation",
            "person_1": "Nicolaus Copernicus",
            "person_2": "Johannes Kepler",
            "person_3": "Galileo Galilei",
            "field_1": "Astrophysics",
            "field_2": "Cosmology",
            "field_3": "Space exploration",
            "field_4": "Astrobiology"
        },
        "human anatomy": {
            "subtopic": "physiology",
            "field": "medicine",
            "principle_1": "Functional organization",
            "principle_2": "Systemic integration",
            "principle_3": "Homeostatic regulation",
            "person_1": "Andreas Vesalius",
            "person_2": "William Harvey",
            "person_3": "Gray's Anatomy authors",
            "field_1": "Biology",
            "field_2": "Medicine",
            "field_3": "Kinesiology",
            "field_4": "Physical therapy"
        }
    }
    
    default_kb = {
        "subtopic": "related areas",
        "field": "academic study",
        "principle_1": "Fundamental understanding of core concepts",
        "principle_2": "Application of theoretical knowledge",
        "principle_3": "Critical analysis of information",
        "person_1": "Early pioneers in the field",
        "person_2": "Modern researchers",
        "person_3": "Academic theorists",
        "field_1": "Theoretical study",
        "field_2": "Practical applications",
        "field_3": "Historical context",
        "field_4": "Modern developments"
    }
    
    topic_lower = topic.lower()
    kb = knowledge_bases.get(topic_lower, default_kb)
    
    questions = []
    used_templates = []
    
    for i in range(min(num_questions, len(templates))):
        template = templates[i]
        
        question_text = template["question_template"].format(topic=topic)
        
        options = [opt.format(topic=topic, **kb) for opt in template["options_templates"]]
        
        correct_answer = options[template["correct_index"]]
        
        questions.append({
            "question": question_text,
            "options": options,
            "correct_answer": correct_answer
        })
        used_templates.append(template)
    
    if num_questions > len(templates):
        for i in range(len(templates), num_questions):
            template_idx = i % len(templates)
            template = templates[template_idx]
            
            variation = i // len(templates)
            question_text = template["question_template"].format(topic=f"{topic} (variation {variation+1})")
            
            options = [f"{opt.format(topic=topic, **kb)} (variation {variation+1})" 
                      for opt in template["options_templates"]]
            
            correct_answer = options[template["correct_index"]]
            
            questions.append({
                "question": question_text,
                "options": options,
                "correct_answer": correct_answer
            })
    
    return questions

@app.route('/generate-quiz', methods=['POST'])
def generate_quiz():
    start_time = time.time()
    try:
        data = request.json
        if not data:
            logger.warning("No data provided in request")
            return jsonify({"error": "No data provided"}), 400
        
        topic = data.get('topic', '')
        num_questions = int(data.get('num_questions', 5))
        
        if not topic:
            logger.warning("Topic is required but not provided")
            return jsonify({"error": "Topic is required"}), 400
        
        if num_questions < 1 or num_questions > 10:
            logger.warning(f"Invalid number of questions requested: {num_questions}, clamping to 1-10")
            num_questions = max(1, min(10, num_questions))
        
        logger.info(f"Generating quiz about '{topic}' with {num_questions} questions...")
        
        if question_generator is None:
            load_model()
        
        questions = generate_questions_with_t5(topic, num_questions)
        
        elapsed_time = time.time() - start_time
        logger.info(f"Quiz generation complete, generated {len(questions)} questions in {elapsed_time:.2f} seconds")
        
        return jsonify({"questions": questions})
        
    except Exception as e:
        elapsed_time = time.time() - start_time
        logger.error(f"Error in generate_quiz: {e} (after {elapsed_time:.2f} seconds)")
        return jsonify({"error": str(e)}), 500

@app.route('/health', methods=['GET'])
def health_check():
    model_status = "loaded" if question_generator is not None else "not_loaded"
    return jsonify({
        "status": "ok", 
        "message": "Quiz generator API is running",
        "model_status": model_status
    }), 200

if __name__ == '__main__':
    app.run(debug=True, host='0.0.0.0', port=5000)